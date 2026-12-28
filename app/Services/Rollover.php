<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\CareOffering;
use App\Models\JobDuty;
use App\Models\LessonTable;
use App\Models\PlanningParameter;
use App\Models\PlanResource;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\StaffingPlan;
use App\Models\StaffMember;
use App\Models\SurveyQuestion;
use App\Planning\Defaults;
use App\Planning\PlanLoader;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Support\Facades\DB;

/**
 * Planung ins Folgejahr übernehmen (STF-F-25, ST-A3): Klassen steigen auf, Personen, Ressourcen und Gefässe kommen mit,
 * Zuteilungen auf Wunsch. Die bisherige Planung bleibt unverändert.
 */
final class Rollover
{
    private const LAST_GRADE = ['kindergarten' => 2, 'primary' => 6, 'secondary' => 3];

    public static function run(StaffingPlan $source, SchoolYear $year, bool $withAllocations): StaffingPlan
    {
        if ($year->id === $source->school_year_id || StaffingPlan::query()->where('school_id', $source->school_id)->where('school_year_id', $year->id)->exists()) {
            throw new ProblemException(409, 'duplicate', 'Für dieses Schuljahr gibt es schon eine Planung.');
        }

        return DB::transaction(function () use ($source, $year, $withAllocations): StaffingPlan {
            self::yearData($source, $year);
            $plan = StaffingPlan::query()->create([...$source->only(['school_id', 'social_index', 'gsl_first_year_count', 'gsl_following_year_count', 'therapy_fte']), 'student_count' => $source->updated_student_count ?? $source->student_count, 'school_year_id' => $year->id, 'status' => 'planning']);
            $people = self::people($source, $plan, $year);
            $resources = [];
            foreach (PlanResource::query()->where('staffing_plan_id', $source->id)->get() as $resource) {
                $resources[$resource->id] = self::copy($resource, ['staffing_plan_id' => $plan->id])->id;
            }
            Defaults::extraVacation($plan);
            $classes = self::classes($source, $plan, $people, $withAllocations);
            self::assignments($source, $plan, $people, $resources, $classes, $withAllocations);
            foreach (JobDuty::query()->with('participants')->where('staffing_plan_id', $source->id)->get() as $duty) {
                $new = self::copy($duty, ['staffing_plan_id' => $plan->id, 'resource_id' => $duty->resource_id !== null ? $resources[$duty->resource_id] : null]);
                foreach ($duty->participants as $participant) {
                    if (isset($people[$participant->staff_member_id])) {
                        $new->participants()->create(['staff_member_id' => $people[$participant->staff_member_id], 'hours_override' => $participant->hours_override]);
                    }
                }
            }
            foreach (CareOffering::query()->where('staffing_plan_id', $source->id)->get() as $offering) {
                self::copy($offering, ['staffing_plan_id' => $plan->id]);
            }
            foreach (SurveyQuestion::query()->where('staffing_plan_id', $source->id)->where('is_active', true)->get() as $question) {
                self::copy($question, ['staffing_plan_id' => $plan->id]);
            }
            PlanningLog::add($plan->id, 'plan.created', "Planung aus {$source->schoolYear->name} übernommen");

            return $plan;
        });
    }

    /** Vorgaben und Lektionentafeln des Vorjahrs weiterführen; sie gelten als noch nicht geprüft. */
    private static function yearData(StaffingPlan $source, SchoolYear $year): void
    {
        $start = (int) substr($year->starts_on, 0, 4);
        foreach (PlanningParameter::query()->with('ageBands')->where('school_year_id', $source->school_year_id)->get() as $parameters) {
            if (PlanningParameter::query()->where('school_year_id', $year->id)->where('school_level', $parameters->school_level->value)->exists()) {
                continue;
            }
            $new = self::copy($parameters, ['school_year_id' => $year->id, 'reference_year' => $start, 'is_verified' => false]);
            foreach ($parameters->ageBands as $band) {
                $new->ageBands()->create($band->only(['maximum_age', 'net_hours', 'vacation_days']));
            }
        }
        if (! LessonTable::query()->where('school_year_id', $year->id)->exists()) {
            foreach (LessonTable::query()->with('subjects')->where('school_year_id', $source->school_year_id)->get() as $table) {
                $new = self::copy($table, ['school_year_id' => $year->id]);
                foreach ($table->subjects as $subject) {
                    $new->subjects()->create($subject->only(['subject_id', 'weekly_lessons', 'is_half_class']));
                }
            }
        }
        Defaults::schoolYear($year);
    }

    /** @return array<string, string> alte → neue Kennung */
    private static function people(StaffingPlan $source, StaffingPlan $plan, SchoolYear $year): array
    {
        $calculator = PlanLoader::calculator($source);
        $people = [];
        foreach (StaffMember::query()->with('subjects')->where('staffing_plan_id', $source->id)->get() as $member) {
            if ($member->exit_on !== null && $member->exit_on < $year->starts_on) {
                continue;   // ausgetreten
            }
            $new = self::copy($member, ['staffing_plan_id' => $plan->id, 'previous_workload_percent' => min(999, round($calculator->workload($member->id)['total_percent'], 2)), 'is_new' => false, 'remark' => null, 'workload_remark' => null]);
            foreach ($member->subjects as $subject) {
                $new->subjects()->create(['subject_id' => $subject->subject_id]);
            }
            $people[$member->id] = $new->id;
        }

        return $people;
    }

    /**
     * @param  array<string, string>  $people
     * @return array<string, string>
     */
    private static function classes(StaffingPlan $source, StaffingPlan $plan, array $people, bool $withTeachers): array
    {
        $last = self::LAST_GRADE[$source->school->school_level->value];
        $tables = LessonTable::query()->where('school_year_id', $plan->school_year_id)->get()->keyBy('code');
        $classes = [];
        foreach (SchoolClass::query()->with(['teachers', 'lessonTable'])->where('staffing_plan_id', $source->id)->orderBy('code')->get() as $class) {
            $grade = $class->grade + 1;
            if ($grade > $last) {
                continue;   // Austritt nach dem letzten Jahrgang
            }
            // Tafel des neuen Jahrgangs, z. B. «3A» für Abteilung A, sonst «3», sonst die bisherige
            $table = $tables->get($grade.$class->track) ?? $tables->get((string) $grade) ?? $tables->get($class->lessonTable->code);
            if ($table === null) {
                continue;
            }
            $code = str_starts_with($class->code, (string) $class->grade) ? $grade.substr($class->code, strlen((string) $class->grade)) : $class->code;
            $new = self::copy($class, ['staffing_plan_id' => $plan->id, 'grade' => $grade, 'code' => $code, 'previous_code' => $class->code, 'lesson_table_id' => $table->id, 'remark' => null]);
            if ($withTeachers) {
                foreach ($class->teachers as $teacher) {
                    if (isset($people[$teacher->staff_member_id])) {
                        $new->teachers()->create(['staff_member_id' => $people[$teacher->staff_member_id], 'hours' => $teacher->hours]);
                    }
                }
            }
            ClassLessons::create($new);
            $classes[$class->id] = $new->id;
        }

        return $classes;
    }

    /**
     * @param  array<string, string>  $people
     * @param  array<string, string>  $resources
     * @param  array<string, string>  $classes
     */
    private static function assignments(StaffingPlan $source, StaffingPlan $plan, array $people, array $resources, array $classes, bool $withAllocations): void
    {
        foreach (Assignment::query()->with('allocations')->where('staffing_plan_id', $source->id)->orderBy('id')->get() as $assignment) {
            $classId = $assignment->class_id !== null ? ($classes[$assignment->class_id] ?? null) : null;
            if ($assignment->class_id !== null && $classId === null) {
                continue;
            }
            // Lektionen aus der Tafel entstehen für den neuen Jahrgang neu; dieselbe Person unterrichtet das Fach weiter
            $new = $classId !== null && ! $assignment->is_additional
                ? Assignment::query()->where('class_id', $classId)->where('subject_id', $assignment->subject_id)->where('is_additional', false)->first()
                : self::copy($assignment, ['staffing_plan_id' => $plan->id, 'class_id' => $classId, 'resource_id' => $resources[$assignment->resource_id]]);
            if ($new === null || ! $withAllocations) {
                continue;
            }
            $open = $new->teacher_amount !== null ? (float) $new->teacher_amount : (float) $new->student_lessons * ($new->is_half_class ? 2 : 1);
            foreach ($assignment->allocations as $allocation) {
                $amount = min($open, (float) $allocation->amount);
                if ($amount > 0 && isset($people[$allocation->staff_member_id])) {
                    $new->allocations()->create(['staff_member_id' => $people[$allocation->staff_member_id], 'amount' => $amount]);
                    $open -= $amount;
                }
            }
        }
    }

    /**
     * @template T of \App\Models\PlanningModel
     *
     * @param  T  $row
     * @param  array<string, mixed>  $changes
     * @return T
     */
    private static function copy(object $row, array $changes): object
    {
        $new = $row->replicate(['lock_version', 'created_by_id', 'updated_by_id']);
        $new->setAttribute('lock_version', 1);
        $new->fill($changes)->save();

        return $new;
    }
}
