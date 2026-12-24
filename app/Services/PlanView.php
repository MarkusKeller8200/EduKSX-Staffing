<?php

namespace App\Services;

use App\Api\Definitions;
use App\Models\Release;
use App\Models\StaffingPlan;
use App\Models\Subject;
use App\Planning\Calculator;
use App\Planning\PlanLoader;

/** Berechnete Sichten einer Planung für API und Oberfläche; einmal geladen, mehrfach verwendet. */
final class PlanView
{
    public readonly Calculator $calculator;

    public function __construct(public readonly StaffingPlan $plan)
    {
        $this->calculator = PlanLoader::calculator($plan);
    }

    /**
     * Stellenplan mit Rechnungsweg und Ressourcen (STF-F-02, STF-F-12).
     *
     * @return array<string, mixed>
     */
    public function calculation(): array
    {
        return [
            'staffing_plan_id' => $this->plan->id,
            'staffing' => array_map(self::round(...), $this->calculator->staffing()),
            'growth' => self::roundAll($this->calculator->growth()),
            'resources' => $this->resources(),
        ];
    }

    /** @return list<array<string, mixed>> Budget, Bedarf, Verplant und Saldo; dazu die Sicht der freigegebenen Pensen (ST-E4) */
    public function resources(): array
    {
        $released = Releases::active($this->plan)->get()->mapWithKeys(fn (Release $release): array => [$release->staff_member_id => $release->snapshot])->all();
        $current = $this->calculator->resources();
        /** @var array<string, array{lessons: float, hours: int, workload_percent: float, resources: array<string, float>, items: list<string>}> $released */
        $frozen = $this->calculator->resources($released);
        $rows = [];
        foreach ($this->calculator->data->resources as $id => $resource) {
            $x = $current[$id];
            $rows[] = [
                'resource_id' => $id, 'code' => $resource['code'], 'name' => $resource['name'], 'unit' => $resource['unit'], 'is_calculated' => $resource['is_calculated'], 'is_cantonal' => $resource['is_cantonal'],
                'budget' => self::round($x['budget']), 'required' => self::round($x['required']), 'planned' => self::round($x['planned']), 'balance' => self::round($x['balance']),
                'released' => self::round($frozen[$id]['planned']), 'released_balance' => self::round($frozen[$id]['balance']),
                'budget_fte' => self::round($this->calculator->toFte($x['budget'], $resource['unit'])), 'planned_fte' => self::round($this->calculator->toFte($x['planned'], $resource['unit'])),
                'items' => array_map(fn (array $item): array => ['staff_member_id' => $item['person_id'], 'amount' => self::round($item['amount'])], $x['items']),
            ];
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    public function workload(string $memberId): array
    {
        return ['staff_member_id' => $memberId, ...self::roundAll($this->calculator->workload($memberId))];
    }

    /**
     * Kurzfassung je Person (STF-F-10).
     *
     * @return list<array<string, mixed>>
     */
    public function workloads(): array
    {
        $rows = [];
        foreach ($this->calculator->data->people as $id => $person) {
            $w = $this->calculator->workload($id);
            $rows[] = [
                'staff_member_id' => $id, 'name' => $person['name'], 'short_name' => $person['short_name'],
                ...self::roundAll(array_intersect_key($w, array_flip(['age', 'vacation_days', 'net_annual_hours', 'lessons', 'teaching_hours', 'class_teacher_hours', 'additional_hours', 'compensated_hours', 'workload_percent', 'cantonal_percent', 'municipal_percent', 'other_percent', 'total_percent', 'teaching_share_percent', 'reserve_hours', 'agreed', 'findings']))),
            ];
        }

        return $rows;
    }

    /**
     * Soll-Arbeitszeit aus den freigegebenen Pensen (ST-G3), für EduKSX-Time. Entwürfe erscheinen nicht.
     *
     * @return array{school_year: array{name: string, starts_on: string, ends_on: string}, data: list<array{staff_member_id: string, platform_id: string|null, status: string, released_at: string, workload_percent: float, net_annual_hours: float, target_hours: float}>}
     */
    public function targetHours(): array
    {
        $rows = [];
        foreach (Releases::active($this->plan)->with('staffMember.user')->orderBy('released_at')->orderBy('id')->get() as $release) {
            $percent = (float) $release->snapshot['workload_percent'];
            $net = $this->calculator->workload($release->staff_member_id)['net_annual_hours'];
            $rows[] = [
                'staff_member_id' => $release->staff_member_id, 'platform_id' => $release->staffMember->user->platform_id, 'status' => $release->status->value, 'released_at' => $release->released_at->format('Y-m-d\TH:i:s\Z'),
                'workload_percent' => $percent, 'net_annual_hours' => self::round($net), 'target_hours' => round($percent / 100 * $net, 1),
            ];
        }
        $year = $this->plan->schoolYear;

        return ['school_year' => ['name' => $year->name, 'starts_on' => substr($year->starts_on, 0, 10), 'ends_on' => substr($year->ends_on, 0, 10)], 'data' => $rows];
    }

    /**
     * Alle Hinweise der Planung (ST-Z20, ST-Z14, ST-E7).
     *
     * @return list<array{level: string, area: string, subject: string, text: string, law: array{act: string, paragraph: string, note: string}|null, link: string}>
     */
    public function checks(): array
    {
        $checks = [];
        foreach ($this->calculator->data->classes as $class) {
            $size = $this->calculator->classSize($class);
            if ($size['level'] !== 'ok') {
                $checks[] = ['level' => $size['level'], 'area' => 'class', 'subject' => $class['code'], 'text' => $size['text'], 'law' => null, 'link' => '/planung/klassen'];
            }
        }
        foreach ($this->calculator->data->people as $id => $person) {
            foreach ($this->calculator->workload($id)['findings'] as $finding) {
                $checks[] = ['level' => 'warning', 'area' => 'person', 'subject' => $person['name'], 'text' => $finding['text'], 'law' => $finding['law'], 'link' => '/planung/personen/'.$id];
            }
        }
        foreach ($this->resources() as $resource) {
            if ($resource['balance'] < -0.005) {
                $checks[] = ['level' => 'warning', 'area' => 'resource', 'subject' => $resource['name'], 'text' => 'Mehr verplant als Budget vorhanden.', 'law' => null, 'link' => '/planung/ressourcen'];
            }
        }

        return $checks;
    }

    /**
     * Matrix Klasse – Fach – Lehrperson (ST-P8).
     *
     * @return array{subjects: list<array{id: string, code: string, name: string}>, rows: list<array<string, mixed>>}
     */
    public function matrix(): array
    {
        $rows = [];
        $used = [];
        $teacherOf = [];
        foreach ($this->calculator->data->classes as $class) {
            foreach (array_keys($class['teachers']) as $personId) {
                $teacherOf[$personId][] = $class['id'];
            }
        }
        foreach ($this->calculator->data->classes as $classId => $class) {
            $cells = [];
            foreach ($this->calculator->data->assignments as $assignment) {
                if ($assignment['class_id'] !== $classId || $assignment['subject_id'] === null) {
                    continue;
                }
                $used[$assignment['subject_id']] = true;
                $cell = $cells[$assignment['subject_id']] ?? ['target' => 0.0, 'allocated' => 0.0, 'people' => []];
                $cell['target'] += Calculator::target($assignment);
                $cell['allocated'] += Calculator::allocated($assignment);
                foreach ($assignment['allocations'] as $personId => $amount) {
                    $person = $this->calculator->data->people[$personId] ?? null;
                    if ($person !== null) {
                        $cell['people'][] = ['staff_member_id' => $personId, 'short_name' => $person['short_name'] ?? $person['name'], 'name' => $person['name'], 'amount' => self::round($amount),
                            'class_teacher' => array_key_exists($personId, $class['teachers']) ? 'own' : (isset($teacherOf[$personId]) ? 'other' : null)];
                    }
                }
                $cells[$assignment['subject_id']] = $cell;
            }
            $rows[] = ['class_id' => $classId, 'code' => $class['code'], 'cells' => $cells, 'lessons' => array_map(self::round(...), $this->calculator->classLessons($classId))];
        }
        $subjects = Subject::query()->orderBy('sort_order')->get(['id', 'code', 'name'])->filter(fn (Subject $subject): bool => isset($used[$subject->id]));

        return ['subjects' => array_values($subjects->map(fn (Subject $subject): array => ['id' => $subject->id, 'code' => $subject->code, 'name' => $subject->name])->all()), 'rows' => $rows];
    }

    /**
     * Klassen mit Lektionen und Prüfung der Grösse.
     *
     * @return array<string, array<string, mixed>>
     */
    public function classes(): array
    {
        return array_map(fn (array $class): array => ['size' => $this->calculator->classSize($class), 'lessons' => array_map(self::round(...), $this->calculator->classLessons($class['id']))], $this->calculator->data->classes);
    }

    /**
     * Soll und zugeteilte Menge je Einsatz.
     *
     * @return array<string, array{title: string, target: float, allocated: float, open: float, hours: float}>
     */
    public function assignments(): array
    {
        return array_map(function (array $assignment): array {
            $target = Calculator::target($assignment);
            $allocated = Calculator::allocated($assignment);

            return ['title' => $assignment['title'], 'target' => self::round($target), 'allocated' => self::round($allocated), 'open' => self::round($target - $allocated), 'hours' => self::round($this->calculator->guideHours($assignment, $target))];
        }, $this->calculator->data->assignments);
    }

    /**
     * Freigabe je Person samt Vergleich (ST-F2, ST-F4).
     *
     * @return array<string, array<string, mixed>>
     */
    public function releases(): array
    {
        $rows = [];
        foreach (Releases::active($this->plan)->get() as $release) {
            $rows[$release->staff_member_id] = [
                ...Definitions::get('releases')->present($release),
                'comparison' => Releases::compare($release, $this->calculator->snapshot($release->staff_member_id)),
            ];
        }

        return $rows;
    }

    public static function round(float|int $value): float
    {
        return round((float) $value, 4);
    }

    private static function roundAll(mixed $value): mixed
    {
        return is_float($value) ? self::round($value) : (is_array($value) ? array_map(self::roundAll(...), $value) : $value);
    }
}
