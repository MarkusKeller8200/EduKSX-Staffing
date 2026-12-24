<?php

namespace App\Services;

use App\Enums\SurveyStatus;
use App\Models\StaffingPlan;
use App\Models\StaffMember;
use App\Models\WorkloadSurvey;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Support\Facades\DB;

/** Pensenumfrage (STF-F-16): einladen, erinnern, einreichen, übernehmen. */
final class Surveys
{
    /** Felder, die die Person selbst ausfüllt. */
    public const OWN_FIELDS = ['continuation', 'desired_workload_percent', 'desired_lessons', 'levels', 'subjects_wish', 'class_teacher_wish', 'wishes', 'blocked_times', 'free_days', 'remark'];

    /**
     * Einladen; wer noch nicht eingereicht hat, wird erinnert.
     *
     * @param  list<string>  $memberIds
     * @return array{invited: int, reminded: int}
     */
    public static function invite(StaffingPlan $plan, array $memberIds): array
    {
        return DB::transaction(function () use ($plan, $memberIds): array {
            $count = ['invited' => 0, 'reminded' => 0];
            foreach (StaffMember::query()->where('staffing_plan_id', $plan->id)->whereIn('id', $memberIds)->get() as $member) {
                $survey = WorkloadSurvey::query()->where('staff_member_id', $member->id)->first();
                if ($survey === null) {
                    WorkloadSurvey::query()->create(['staff_member_id' => $member->id, 'status' => SurveyStatus::Invited, 'invited_at' => now()]);
                    $count['invited']++;
                } elseif (in_array($survey->status, [SurveyStatus::Invited, SurveyStatus::InProgress], true)) {
                    $survey->update(['reminded_at' => now()]);
                    $count['reminded']++;
                }
            }
            if (array_sum($count) > 0) {
                PlanningLog::add($plan->id, 'survey.invited', "Pensenumfrage: {$count['invited']} eingeladen, {$count['reminded']} erinnert");
            }

            return $count;
        });
    }

    /** @param  array<string, mixed>  $answers */
    public static function save(WorkloadSurvey $survey, array $answers): void
    {
        self::requireOpen($survey);
        $survey->update([...array_intersect_key($answers, array_flip(self::OWN_FIELDS)), 'status' => SurveyStatus::InProgress]);
    }

    public static function submit(WorkloadSurvey $survey): void
    {
        self::requireOpen($survey);
        if ($survey->continuation === null) {
            throw new ProblemException(409, 'survey_incomplete', 'Bitte zuerst angeben, ob Sie weiterarbeiten möchten.');
        }
        DB::transaction(function () use ($survey): void {
            $survey->update(['status' => SurveyStatus::Submitted, 'submitted_at' => now()]);
            PlanningLog::add($survey->staffMember->staffing_plan_id, 'survey.submitted', 'Pensenumfrage eingereicht', $survey->staffMember);
        });
    }

    /** Wunschpensum als vereinbarten Beschäftigungsgrad in die Planung übernehmen (ST-H3). */
    public static function apply(WorkloadSurvey $survey): void
    {
        if ($survey->status !== SurveyStatus::Submitted) {
            throw new ProblemException(409, 'survey_not_submitted', 'Nur eine eingereichte Umfrage lässt sich übernehmen.');
        }
        DB::transaction(function () use ($survey): void {
            if ($survey->desired_workload_percent !== null) {
                $survey->staffMember->update(['agreed_workload_percent' => $survey->desired_workload_percent]);
            }
            $survey->update(['status' => SurveyStatus::Applied]);
            PlanningLog::add($survey->staffMember->staffing_plan_id, 'survey.applied', 'Pensenwunsch in die Planung übernommen', $survey->staffMember);
        });
    }

    private static function requireOpen(WorkloadSurvey $survey): void
    {
        if (! in_array($survey->status, [SurveyStatus::Invited, SurveyStatus::InProgress], true)) {
            throw new ProblemException(409, 'survey_closed', 'Die Umfrage ist schon eingereicht. Änderungen bitte mit der Schulleitung besprechen.');
        }
    }
}
