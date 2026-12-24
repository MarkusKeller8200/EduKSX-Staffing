<?php

namespace App\Services;

use App\Enums\Funding;
use App\Models\Absence;
use App\Models\Assignment;
use App\Models\MidYearChange;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Planning\Calculator;
use Carbon\CarbonImmutable;

/**
 * Angaben der Planung für das VZE-Tool des Volksschulamts (ST-Z25). Die Excel-Datei selbst bleibt im Browser: Der Server
 * liefert nur die Werte, resources/js/vze schreibt sie in die Eingabezellen.
 */
final class VzeTool
{
    /** @return array<string, mixed> */
    public static function data(PlanView $view): array
    {
        $plan = $view->plan;
        $calculator = $view->calculator;
        $data = $calculator->data;
        $code = fn (?string $resourceId): ?string => $data->resources[$resourceId ?? '']['code'] ?? null;
        $name = fn (string $id): string => $data->people[$id]['name'] ?? '';
        $annual = fn (string $id, float $amount): float => $amount * Calculator::semesterShare($data->assignments[$id]);

        $isSpecialNeeds = Subject::query()->where('code', 'IF')->value('id');
        $changes = MidYearChange::query()->where('staffing_plan_id', $plan->id)->where('funding', Funding::DesignPool->value)->where('status', '<>', 'rejected')->get();
        $additional = [];
        foreach (Assignment::query()->where('staffing_plan_id', $plan->id)->pluck('is_additional', 'id') as $id => $value) {
            $additional[(string) $id] = (bool) $value;
        }

        $classes = [];
        foreach ($data->classes as $class) {
            $lessons = 0.0;
            foreach ($data->assignments as $id => $assignment) {
                if ($assignment['class_id'] === $class['id'] && $code($assignment['resource_id']) === 'teaching' && ! ($additional[$id] ?? false) && $assignment['unit'] === 'weekly_lessons') {
                    $lessons += $annual($assignment['id'], Calculator::target($assignment));
                }
            }
            $classes[] = [
                'code' => $class['code'], 'grade' => $class['grade'], 'track' => $class['track'], 'student_count' => $class['student_count'],
                'teachers' => implode(' / ', array_map($name, array_keys($class['teachers']))), 'lessons' => PlanView::round($lessons),
                'pool_lessons' => (float) $changes->where('class_id', $class['id'])->sum(fn (MidYearChange $change): float => (float) $change->weekly_lessons),
            ];
        }

        $specialNeeds = 0.0;
        $perPerson = [];
        foreach ($data->assignments as $assignment) {
            $isIf = $assignment['subject_id'] !== null && $assignment['subject_id'] === $isSpecialNeeds;
            $specialNeeds += $isIf ? $annual($assignment['id'], Calculator::target($assignment)) : 0.0;
            foreach ($assignment['allocations'] as $personId => $amount) {
                if ($isIf) {
                    $perPerson[$personId]['special_needs_lessons'] = ($perPerson[$personId]['special_needs_lessons'] ?? 0.0) + $annual($assignment['id'], $amount);
                } elseif ($code($assignment['resource_id']) === 'teaching' && $assignment['unit'] === 'weekly_lessons') {
                    $perPerson[$personId]['class_lessons'] = ($perPerson[$personId]['class_lessons'] ?? 0.0) + $annual($assignment['id'], $amount);
                }
            }
        }

        $teachers = [];
        foreach ($perPerson as $personId => $row) {
            if (($row['special_needs_lessons'] ?? 0.0) > 0) {
                $teachers[] = ['name' => $name((string) $personId), 'special_needs_lessons' => PlanView::round($row['special_needs_lessons']), 'class_lessons' => PlanView::round($row['class_lessons'] ?? 0.0)];
            }
        }

        $increase = [];
        foreach ($data->duties as $duty) {
            if ($code($duty['resource_id']) === 'pool' && $duty['funding_type'] === 'additional') {
                foreach (array_keys($duty['participants']) as $personId) {
                    $increase[$personId] = ($increase[$personId] ?? 0.0) + $calculator->dutyHours($duty, $personId) / ($data->parameter('hours_per_annual_lesson') * $data->parameter('lessons_per_fte'));
                }
            }
        }

        $principals = [];
        foreach ($data->assignments as $assignment) {
            if ($code($assignment['resource_id']) === 'principal') {
                foreach ($assignment['allocations'] as $personId => $amount) {
                    $principals[] = ['name' => $name($personId), 'fte' => PlanView::round($amount / 100)];
                }
            }
        }
        $staffing = $calculator->staffing();
        $members = StaffMember::query()->where('staffing_plan_id', $plan->id)->select('id');

        return [
            'school' => $plan->school->name,
            'school_year' => $plan->schoolYear->name,
            'school_level' => $plan->school->school_level->value,
            'classes' => $classes,
            'pool_fte' => PlanView::round($staffing['pool_fte']),
            'special_needs_lessons' => PlanView::round($specialNeeds),
            'workload_increases' => array_map(fn (string $id): array => ['name' => $name($id), 'fte' => PlanView::round($increase[$id])], array_map(strval(...), array_keys($increase))),
            'substitutions' => array_values(Absence::query()->whereIn('staff_member_id', $members)->where('funding', Funding::DesignPool->value)->orderBy('valid_from')->get()
                ->map(fn (Absence $absence): array => ['lessons' => PlanView::round((float) $absence->weekly_lessons * self::weeks($absence))])->all()),
            'principal' => [
                'fte' => PlanView::round($staffing['principal_fte']),
                'coordination_fte' => PlanView::round($staffing['coordination_fte']),
                'people' => $principals,
                'coordinators' => array_values($plan->coordinations->map(fn ($entry): array => ['name' => $name($entry->staff_member_id), 'fte' => (float) $entry->fte])->all()),
            ],
            'special_needs_teachers' => $teachers,
        ];
    }

    /** Angefangene Schulwochen eines Ausfalls. */
    private static function weeks(Absence $absence): int
    {
        $days = (int) CarbonImmutable::parse($absence->valid_from)->diffInDays(CarbonImmutable::parse($absence->valid_until)) + 1;

        return max(1, (int) ceil($days / 7));
    }
}
