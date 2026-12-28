<?php

namespace App\Planning;

use App\Models\Assignment;
use App\Models\AssignmentAllocation;
use App\Models\CareOffering;
use App\Models\ClassTeacher;
use App\Models\JobDuty;
use App\Models\JobDutyParticipant;
use App\Models\PlanningParameter;
use App\Models\PlanningParameterAgeBand;
use App\Models\PlanResource;
use App\Models\SchoolClass;
use App\Models\StaffingPlan;
use App\Models\StaffMember;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Database\Eloquent\Collection;

/** Liest eine Planung aus der Datenbank und gibt sie als reine Werte an den Berechnungskern weiter. */
final class PlanLoader
{
    public static function calculator(StaffingPlan $plan): Calculator
    {
        return new Calculator(self::load($plan));
    }

    public static function parameters(StaffingPlan $plan): PlanningParameter
    {
        return PlanningParameter::query()->with('ageBands')
            ->where('school_year_id', $plan->school_year_id)->where('school_level', $plan->school->school_level->value)->first()
            ?? throw new ProblemException(409, 'parameters_missing', 'Für dieses Schuljahr und diese Schulstufe fehlen die kantonalen Vorgaben (Einstellungen › Vorgaben).');
    }

    public static function load(StaffingPlan $plan): PlanData
    {
        $parameters = self::parameters($plan);
        $numbers = array_map(floatval(...), array_filter($parameters->getAttributes(), fn (mixed $value, string $key): bool => is_numeric($value) && ! str_ends_with($key, '_id') && ! in_array($key, ['id', 'lock_version'], true), ARRAY_FILTER_USE_BOTH));

        return new PlanData(
            $numbers,
            array_values($parameters->ageBands->sortBy('maximum_age')->map(fn (PlanningParameterAgeBand $band): array => ['maximum_age' => $band->maximum_age, 'net_hours' => (float) $band->net_hours, 'vacation_days' => $band->vacation_days])->all()),
            $parameters->maximum_class_sizes,
            [
                'student_count' => $plan->student_count,
                'updated_student_count' => $plan->updated_student_count,
                'social_index' => (float) $plan->social_index,
                'gsl_first_year_count' => $plan->gsl_first_year_count,
                'gsl_following_year_count' => $plan->gsl_following_year_count,
            ],
            self::people($plan),
            self::classes($plan),
            self::resources($plan),
            self::assignments($plan),
            self::duties($plan),
            array_values(CareOffering::query()->where('staffing_plan_id', $plan->id)->orderBy('id')->get()
                ->map(fn (CareOffering $x): array => ['id' => $x->id, 'starts_at_time' => $x->starts_at_time, 'ends_at_time' => $x->ends_at_time, 'child_count' => $x->child_count])->all()),
        );
    }

    /** @return array<string, array{id: string, name: string, short_name: string|null, birth_on: string|null, agreed_workload_percent: float|null, is_in_induction: bool}> */
    private static function people(StaffingPlan $plan): array
    {
        return self::keyed(StaffMember::query()->with('user')->where('staffing_plan_id', $plan->id)->orderBy('id')->get(), fn (StaffMember $x): array => [
            'id' => $x->id,
            'name' => $x->user->name,
            'short_name' => $x->user->short_name,
            'birth_on' => $x->birth_on !== null ? substr($x->birth_on, 0, 10) : null,
            'agreed_workload_percent' => self::number($x->agreed_workload_percent),
            'is_in_induction' => $x->is_in_induction,
        ]);
    }

    /** @return array<string, array{id: string, code: string, grade: int, track: string|null, student_count: int, fte: float, class_lessons: float, teachers: array<string, float|null>}> */
    private static function classes(StaffingPlan $plan): array
    {
        return self::keyed(SchoolClass::query()->with(['lessonTable', 'teachers'])->where('staffing_plan_id', $plan->id)->orderBy('code')->get(), fn (SchoolClass $x): array => [
            'id' => $x->id,
            'code' => $x->code,
            'grade' => $x->grade,
            'track' => $x->track,
            'student_count' => $x->student_count,
            'fte' => (float) $x->lessonTable->fte,
            'class_lessons' => (float) $x->lessonTable->class_lessons,
            'teachers' => $x->teachers->sortBy('id')->mapWithKeys(fn (ClassTeacher $t): array => [$t->staff_member_id => self::number($t->hours)])->all(),
        ]);
    }

    /** @return array<string, array{id: string, code: string, name: string, unit: string, is_calculated: bool, is_cantonal: bool, budget: float}> */
    private static function resources(StaffingPlan $plan): array
    {
        return self::keyed(PlanResource::query()->where('staffing_plan_id', $plan->id)->when(! $plan->school->has_extra_vacation_resource, fn ($query) => $query->where('code', '!=', Defaults::EXTRA_VACATION))->orderBy('sort_order')->orderBy('id')->get(), fn (PlanResource $x): array => [
            'id' => $x->id, 'code' => $x->code, 'name' => $x->name, 'unit' => $x->unit->value, 'is_calculated' => $x->is_calculated, 'is_cantonal' => $x->is_cantonal, 'budget' => (float) $x->budget,
        ]);
    }

    /** @return array<string, array{id: string, group: string, title: string, class_id: string|null, subject_id: string|null, unit: string, student_lessons: float|null, teacher_amount: float|null, is_half_class: bool, is_first_semester: bool, is_second_semester: bool, hours_factor: float|null, resource_id: string|null, employment_type: string|null, allocations: array<string, float>}> */
    private static function assignments(StaffingPlan $plan): array
    {
        return self::keyed(Assignment::query()->with(['allocations', 'class', 'subject'])->where('staffing_plan_id', $plan->id)->orderBy('id')->get(), fn (Assignment $x): array => [
            'id' => $x->id,
            'group' => $x->assignment_group->value,
            'title' => self::title($x),
            'class_id' => $x->class_id,
            'subject_id' => $x->subject_id,
            'unit' => $x->unit->value,
            'student_lessons' => self::number($x->student_lessons),
            'teacher_amount' => self::number($x->teacher_amount),
            'is_half_class' => $x->is_half_class,
            'is_first_semester' => $x->is_first_semester,
            'is_second_semester' => $x->is_second_semester,
            'hours_factor' => self::number($x->hours_factor),
            'resource_id' => $x->resource_id,
            'employment_type' => $x->employment_type?->value,
            'allocations' => $x->allocations->sortBy('id')->mapWithKeys(fn (AssignmentAllocation $a): array => [$a->staff_member_id => (float) $a->amount])->all(),
        ]);
    }

    public static function title(Assignment $assignment): string
    {
        $title = trim(($assignment->class->code ?? '').' '.($assignment->subject->name ?? ''));

        return $assignment->name ?? ($title !== '' ? $title : ($assignment->category ?? 'Einsatz'));
    }

    /** @return array<string, array{id: string, name: string, area: string, funding_type: string, rule_type: string, hours: float|null, base_hours: float|null, base_up_to_lessons: float|null, full_from_lessons: float|null, maximum_hours: float|null, session_count: int|null, attendance_hours: float|null, preparation_hours: float|null, is_relief: bool, is_custodianship: bool, is_compensated: bool, resource_id: string|null, participants: array<string, float|null>}> */
    private static function duties(StaffingPlan $plan): array
    {
        return self::keyed(JobDuty::query()->with('participants')->where('staffing_plan_id', $plan->id)->orderBy('id')->get(), fn (JobDuty $x): array => [
            'id' => $x->id,
            'name' => $x->name,
            'area' => $x->area->value,
            'funding_type' => $x->funding_type->value,
            'rule_type' => $x->rule_type->value,
            'hours' => self::number($x->hours),
            'base_hours' => self::number($x->base_hours),
            'base_up_to_lessons' => self::number($x->base_up_to_lessons),
            'full_from_lessons' => self::number($x->full_from_lessons),
            'maximum_hours' => self::number($x->maximum_hours),
            'session_count' => $x->session_count,
            'attendance_hours' => self::number($x->attendance_hours),
            'preparation_hours' => self::number($x->preparation_hours),
            'is_relief' => $x->is_relief,
            'is_custodianship' => $x->is_custodianship,
            'is_compensated' => $x->is_compensated,
            'resource_id' => $x->resource_id,
            'participants' => $x->participants->sortBy('id')->mapWithKeys(fn (JobDutyParticipant $p): array => [$p->staff_member_id => self::number($p->hours_override)])->all(),
        ]);
    }

    private static function number(?string $value): ?float
    {
        return $value !== null ? (float) $value : null;
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     * @template TValue
     *
     * @param  Collection<int, TModel>  $rows
     * @param  callable(TModel): TValue  $map
     * @return array<string, TValue>
     */
    private static function keyed(Collection $rows, callable $map): array
    {
        $result = [];
        foreach ($rows as $row) {
            $result[(string) $row->getKey()] = $map($row);
        }

        return $result;
    }
}
