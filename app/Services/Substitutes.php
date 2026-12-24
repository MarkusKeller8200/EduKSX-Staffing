<?php

namespace App\Services;

use App\Enums\StaffType;
use App\Models\Absence;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Models\WorkloadSurvey;
use Illuminate\Database\Eloquent\Builder;

/**
 * Vorschläge für eine Stellvertretung (ST-J6) aus der Planung derselben Schule: zuerst der Pool, dann wer die meisten
 * Fächer der abwesenden Person unterrichtet, dann wer am meisten freie Lektionen hat. Entscheiden muss die Schulleitung.
 */
final class Substitutes
{
    private const LIMIT = 10;

    /**
     * @param  bool  $withBlockedTimes  Sperrzeiten aus der Pensenumfrage liest nur, wer die Umfrage führt
     * @return array{subjects: list<string>, data: list<array{staff_member_id: string, name: string, is_pool: bool, subjects: list<string>, total_percent: float, free_lessons: float, blocked_times: string|null}>}
     */
    public static function for(Absence $absence, bool $withBlockedTimes): array
    {
        $view = new PlanView($absence->staffMember->staffingPlan);
        $calculator = $view->calculator;
        $needed = [];
        foreach ($calculator->data->assignments as $assignment) {
            if ($assignment['subject_id'] !== null && ($assignment['allocations'][$absence->staff_member_id] ?? 0.0) > 0) {
                $needed[$assignment['subject_id']] = true;
            }
        }
        $codes = Subject::query()->whereIn('id', array_keys($needed))->orderBy('sort_order')->pluck('code', 'id')->all();
        // wer im gleichen Zeitraum selbst fehlt oder schon vertritt, fällt weg
        $overlapping = Absence::query()->whereKeyNot($absence->id)->where('valid_from', '<=', $absence->valid_until)->where('valid_until', '>=', $absence->valid_from)
            ->whereIn('staff_member_id', StaffMember::query()->where('staffing_plan_id', $view->plan->id)->select('id'))->get(['staff_member_id', 'substitute_id']);
        $busy = [$absence->staff_member_id, ...$overlapping->pluck('staff_member_id')->all(), ...$overlapping->pluck('substitute_id')->filter()->all()];
        $people = StaffMember::query()->with(['subjects', 'user'])->where('staffing_plan_id', $view->plan->id)->whereNotIn('id', $busy)
            ->whereIn('staff_type', [StaffType::Teacher->value, StaffType::SpecialNeedsTeacher->value, StaffType::GslTeacher->value, StaffType::Substitute->value])
            ->where(fn (Builder $query) => $query->whereNull('entry_on')->orWhere('entry_on', '<=', $absence->valid_from))
            ->where(fn (Builder $query) => $query->whereNull('exit_on')->orWhere('exit_on', '>=', $absence->valid_until))->get();
        $blocked = $withBlockedTimes ? WorkloadSurvey::query()->whereIn('staff_member_id', $people->modelKeys())->whereNotNull('blocked_times')->pluck('blocked_times', 'staff_member_id')->all() : [];

        $rows = [];
        foreach ($people as $person) {
            $isPool = $person->staff_type === StaffType::Substitute;
            $subjects = array_values(array_intersect_key($codes, array_flip($person->subjects->pluck('subject_id')->all())));
            if (! $isPool && $codes !== [] && $subjects === []) {
                continue;
            }
            $percent = $calculator->workload($person->id)['total_percent'];
            $rows[] = [
                'staff_member_id' => $person->id, 'name' => $person->user->name, 'is_pool' => $isPool, 'subjects' => $subjects, 'total_percent' => PlanView::round($percent),
                'free_lessons' => PlanView::round(max(0.0, $calculator->data->parameter('maximum_workload_percent') - $percent) / 100 * $calculator->data->parameter('lessons_per_fte')),
                'blocked_times' => $blocked[$person->id] ?? null,
            ];
        }
        usort($rows, fn (array $a, array $b): int => [$b['is_pool'], count($b['subjects']), $b['free_lessons'], $a['name']] <=> [$a['is_pool'], count($a['subjects']), $a['free_lessons'], $b['name']]);

        return ['subjects' => array_values($codes), 'data' => array_slice($rows, 0, self::LIMIT)];
    }
}
