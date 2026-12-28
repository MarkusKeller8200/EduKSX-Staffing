<?php

namespace App\Planning;

/**
 * Berechnungskern (KONZEPT-STAFFING §6): VZE, Pensum, Berufsauftrag, Ressourcen und Prüfregeln als reine Funktionen
 * über PlanData. Referenztest gegen den Prototyp: tests/Unit/CalculatorTest.php.
 *
 * Einheiten: Wochenlektionen (WL), Stellenprozent (%), Wochenstunden während der Schulwochen (WStd). Semesterfächer
 * zählen halb, Halbklassen verdoppeln die Lektionen der Lehrpersonen, ein Faktor am Einsatz geht dem Standard vor.
 *
 * @phpstan-import-type Person from PlanData
 * @phpstan-import-type Assignment from PlanData
 * @phpstan-import-type ResourceData from PlanData
 * @phpstan-import-type Duty from PlanData
 * @phpstan-import-type SchoolClass from PlanData
 * @phpstan-import-type AgeBand from PlanData
 *
 * @phpstan-type Law array{act: string, paragraph: string, note: string}
 * @phpstan-type Finding array{key: string, text: string, law: Law|null}
 * @phpstan-type Area array{target: float, planned: float}
 * @phpstan-type Workload array{
 *     net_annual_hours: float, vacation_days: int, age: int|null, lessons: float, factor: float, teaching_hours: float,
 *     class_teacher_hours: float, additional_hours: float, compensated_hours: float, net_hours: float,
 *     teaching_share_percent: float, workload_percent: float, municipal_percent: float, cantonal_percent: float,
 *     other_percent: float, other_hours: float, total_percent: float, flex_hours: float, reserve_hours: float,
 *     areas: array<string, Area>, agreed: array{percent: float, target_hours: float, actual_hours: float, difference_hours: float}|null,
 *     assignments: list<array{id: string, title: string, amount: float, unit: string, lessons: float, factor: float, hours: float, employment_type: string}>,
 *     positions: list<array{id: string, title: string, amount: float, unit: string, percent: float, hours: float, employment_type: string}>,
 *     class_teacher: list<array{class_id: string, code: string, hours: float, is_shared: bool, lessons_in_class: float}>,
 *     duties: list<array{id: string, name: string, area: string, funding_type: string, hours: float, is_compensated: bool}>,
 *     findings: list<Finding>}
 * @phpstan-type Snapshot array{lessons: float, hours: int, workload_percent: float, resources: array<string, float>, items: list<string>}
 */
final class Calculator
{
    public const AREAS = ['school' => 'Schule', 'collaboration' => 'Zusammenarbeit', 'training' => 'Weiterbildung'];

    /** Ab so vielen zusätzlichen Schüler:innen gibt es einen Kredit (ST-Z10). */
    public const GROWTH_FROM = 5;

    /** @var array<string, list<array{assignment: Assignment, amount: float}>> Zuteilungen je Person */
    private array $allocations = [];

    /** @var array<string, array<string, float>> WL je Person und Klasse, ohne Semesterkürzung */
    private array $lessonsInClass = [];

    /** @var array<string, list<SchoolClass>> Klassen je Klassenlehrperson */
    private array $classesOf = [];

    /** @var array<string, float> */
    private array $annualLessons = [];

    /** @var array<string, Workload> */
    private array $workloads = [];

    public function __construct(public readonly PlanData $data)
    {
        foreach ($data->assignments as $assignment) {
            foreach ($assignment['allocations'] as $personId => $amount) {
                if ($amount == 0.0) {
                    continue;
                }
                $this->allocations[$personId][] = ['assignment' => $assignment, 'amount' => $amount];
                if ($assignment['class_id'] !== null && $assignment['unit'] === 'weekly_lessons') {
                    $this->lessonsInClass[$personId][$assignment['class_id']] = ($this->lessonsInClass[$personId][$assignment['class_id']] ?? 0.0) + $amount;
                }
            }
        }
        foreach ($data->classes as $class) {
            foreach (array_keys($class['teachers']) as $personId) {
                $this->classesOf[$personId][] = $class;
            }
        }
    }

    // ------------------------------------------------------------------ Einsätze und Einheiten

    /** @param  Assignment  $assignment */
    public static function semesterShare(array $assignment): float
    {
        return ((int) $assignment['is_first_semester'] + (int) $assignment['is_second_semester']) / 2;
    }

    /**
     * Soll der Lehrpersonen in der Einheit des Einsatzes.
     *
     * @param  Assignment  $assignment
     */
    public static function target(array $assignment): float
    {
        return $assignment['teacher_amount'] ?? ($assignment['student_lessons'] ?? 0.0) * ($assignment['is_half_class'] ? 2 : 1);
    }

    /** @param  Assignment  $assignment */
    public static function allocated(array $assignment): float
    {
        return array_sum($assignment['allocations']);
    }

    /**
     * Jahresstunden nach Richtwert, ohne persönliche Faktoren.
     *
     * @param  Assignment  $assignment
     */
    public function guideHours(array $assignment, float $amount): float
    {
        return match ($assignment['unit']) {
            'weekly_lessons' => $amount * self::semesterShare($assignment) * $this->data->parameter('hours_per_annual_lesson'),
            'percent' => $amount / 100 * $this->data->parameter('full_time_hours'),
            default => $amount * $this->data->parameter('school_weeks'),
        };
    }

    /**
     * Wert eines Einsatzes in einer anderen Einheit; WL sind immer aufs Jahr gerechnet.
     *
     * @param  Assignment  $assignment
     */
    public function convert(array $assignment, float $amount, string $unit): float
    {
        if ($assignment['unit'] === $unit) {
            return $unit === 'weekly_lessons' ? $amount * self::semesterShare($assignment) : $amount;
        }

        return $this->hoursTo($this->guideHours($assignment, $amount), $unit);
    }

    private function hoursTo(float $hours, string $unit): float
    {
        return match ($unit) {
            'weekly_lessons' => self::divide($hours, $this->data->parameter('hours_per_annual_lesson')),
            'percent' => self::divide($hours, $this->data->parameter('full_time_hours')) * 100,
            'weekly_hours' => self::divide($hours, $this->data->parameter('school_weeks')),
            'fte' => self::divide($hours, $this->data->parameter('full_time_hours')),
            default => $hours,
        };
    }

    /** @param  Assignment  $assignment */
    private function employmentType(array $assignment): string
    {
        return $assignment['employment_type'] ?? (($this->data->resources[$assignment['resource_id'] ?? '']['is_cantonal'] ?? true) ? 'cantonal' : 'municipal');
    }

    // ------------------------------------------------------------------ Stellenplan (ST-Z1 bis ST-Z8)

    /** @return array{fte: float, lessons: float, principal_fte: float, pool_fte: float, pool_lessons: float, coordination_fte: float, therapy_maximum_fte: float, gsl_lessons: float, classes_fte: float} */
    public function staffing(): array
    {
        $plan = $this->data->plan;
        $p = $this->data->parameter(...);
        $fte = self::divide($plan['student_count'] * $plan['social_index'] * $p('correction_factor'), $p('base_value') * 100);
        $pool = $p('design_pool_per_fte') * $fte;

        return [
            'fte' => $fte,
            'lessons' => $fte * $p('lessons_per_fte'),
            'principal_fte' => $p('principal_base_fte') + $p('principal_per_fte') * $fte + ($fte >= 25 ? floor($fte / 25) * $p('principal_large_per_25_fte') : 0.0),
            'pool_fte' => $pool,
            'pool_lessons' => $pool * $p('lessons_per_fte'),
            'coordination_fte' => $p('coordination_per_fte') * $fte,
            'therapy_maximum_fte' => $p('therapy_max_per_100_students') * $plan['student_count'] / 100,
            'gsl_lessons' => $plan['gsl_first_year_count'] * $p('gsl_first_year_lessons') + $plan['gsl_following_year_count'] * $p('gsl_following_year_lessons'),
            'classes_fte' => array_sum(array_column($this->data->classes, 'fte')),
        ];
    }

    /**
     * Zusätzliche VZE bei mehr Schüler:innen nach dem Stichtag (ST-Z10); weniger Schüler:innen ergeben negative Werte.
     * Ein Kredit entsteht erst ab fünf zusätzlichen Schüler:innen.
     *
     * @return array{students: int, fte: float, lessons: float, is_credit: bool}|null null = keine neue Schülerzahl erfasst
     */
    public function growth(): ?array
    {
        $plan = $this->data->plan;
        if ($plan['updated_student_count'] === null) {
            return null;
        }
        $students = $plan['updated_student_count'] - $plan['student_count'];
        $fte = self::divide($students * $plan['social_index'], $this->data->parameter('base_value') * 100);

        return ['students' => $students, 'fte' => $fte, 'lessons' => $fte * $this->data->parameter('lessons_per_fte'), 'is_credit' => $students >= self::GROWTH_FROM];
    }

    /** @param  ResourceData  $resource */
    public function budget(array $resource): float
    {
        if (! $resource['is_calculated']) {
            return $resource['budget'];
        }
        $staffing = $this->staffing();

        return match ($resource['code']) {
            'teaching' => $staffing['lessons'],
            'pool' => $staffing['pool_lessons'],
            'gsl' => $staffing['gsl_lessons'],
            'principal' => $staffing['principal_fte'] * 100,
            default => 0.0,
        };
    }

    // ------------------------------------------------------------------ Klassen (ST-Z14)

    /**
     * @param  SchoolClass  $class
     * @return array{level: string, maximum: int|null, text: string}
     */
    public function classSize(array $class): array
    {
        $maximum = $this->data->classSizes[$class['track'] ?? ''] ?? null;
        $count = $class['student_count'];
        if ($maximum === null) {
            return ['level' => 'info', 'maximum' => null, 'text' => "{$count}, keine Höchstzahl hinterlegt"];
        }

        return match (true) {
            $count > $maximum + 3 => ['level' => 'error', 'maximum' => $maximum, 'text' => "{$count} von höchstens {$maximum}: Massnahme zwingend (Halbklassen, Teamteaching oder Teilung)"],
            $count > $maximum => ['level' => 'warning', 'maximum' => $maximum, 'text' => "{$count} von höchstens {$maximum}: über der Höchstzahl"],
            default => ['level' => 'ok', 'maximum' => $maximum, 'text' => "{$count} von höchstens {$maximum}"],
        };
    }

    /**
     * Lektionen der Klasse: Soll der Schüler:innen nach Tafel gegen Planung, Soll der Lehrpersonen gegen Zuteilung.
     *
     * @return array{student_target: float, student_planned: float, teacher_target: float, teacher_allocated: float}
     */
    public function classLessons(string $classId): array
    {
        $planned = $target = $allocated = 0.0;
        foreach ($this->data->assignments as $assignment) {
            if ($assignment['class_id'] !== $classId || $assignment['unit'] !== 'weekly_lessons') {
                continue;
            }
            $share = self::semesterShare($assignment);
            $planned += $assignment['group'] === 'class_lesson' ? ($assignment['student_lessons'] ?? 0.0) * $share : 0.0;
            $target += self::target($assignment) * $share;
            $allocated += self::allocated($assignment) * $share;
        }

        return ['student_target' => $this->data->classes[$classId]['class_lessons'], 'student_planned' => $planned, 'teacher_target' => $target, 'teacher_allocated' => $allocated];
    }

    // ------------------------------------------------------------------ Personen (ST-Z16 bis ST-Z20)

    /** Alter am Ende des Schuljahrs: Der Ferienanspruch gilt ab dem Schuljahr, in dem das Altersjahr vollendet wird. */
    public function age(?string $birthOn): ?int
    {
        if ($birthOn === null) {
            return null;
        }
        $year = (int) $this->data->parameter('reference_year') + 1;

        return $year - (int) substr($birthOn, 0, 4) - (substr($birthOn, 5, 5) > '07-31' ? 1 : 0);
    }

    /** @return AgeBand ohne Geburtsdatum gilt die Stufe mit der höchsten Netto-Jahresarbeitszeit */
    public function ageBand(?int $age): array
    {
        $bands = $this->data->ageBands;
        if ($bands === []) {
            return ['maximum_age' => 200, 'net_hours' => $this->data->parameter('full_time_hours'), 'vacation_days' => 25];
        }
        if ($age === null) {
            usort($bands, fn (array $a, array $b): int => $b['net_hours'] <=> $a['net_hours']);

            return $bands[0];
        }

        return array_find($bands, fn (array $band): bool => $age <= $band['maximum_age']) ?? $bands[array_key_last($bands)];
    }

    /** Wochenlektionen einer Person im Berufsauftrag, aufs Jahr gerechnet. */
    public function annualLessons(string $personId): float
    {
        return $this->annualLessons[$personId] ??= array_sum(array_map(
            fn (array $row): float => $row['assignment']['group'] === 'position' ? 0.0 : $this->convert($row['assignment'], $row['amount'], 'weekly_lessons'),
            $this->allocations[$personId] ?? [],
        ));
    }

    /**
     * Stunden eines Gefässes des Berufsauftrags für eine Person; Entlastungen sind negativ.
     *
     * @param  Duty  $duty
     */
    public function dutyHours(array $duty, string $personId): float
    {
        if (! array_key_exists($personId, $duty['participants'])) {
            return 0.0;
        }
        $sign = $duty['is_relief'] ? -1 : 1;
        if ($duty['participants'][$personId] !== null) {
            return $sign * $duty['participants'][$personId];
        }
        if ($duty['rule_type'] !== 'linear') {
            return $sign * ($duty['session_count'] !== null && $duty['attendance_hours'] !== null
                ? $duty['session_count'] * ($duty['attendance_hours'] + ($duty['preparation_hours'] ?? 0.0))
                : $duty['hours'] ?? 0.0);
        }
        $full = $duty['hours'] ?? 0.0;
        $lessons = $this->annualLessons($personId);
        $hours = self::divide($full * $lessons, $this->data->parameter('lessons_per_fte'));
        if ($duty['full_from_lessons'] !== null && $lessons >= $duty['full_from_lessons']) {
            $hours = $full;
        }
        if ($duty['base_up_to_lessons'] === null || $lessons <= $duty['base_up_to_lessons']) {
            $hours = max($duty['base_hours'] ?? 0.0, $hours);
        }

        return $sign * min($duty['maximum_hours'] ?? $full, $hours);
    }

    /** @return Workload */
    public function workload(string $personId): array
    {
        return $this->workloads[$personId] ??= $this->calculate($this->data->people[$personId]);
    }

    /**
     * @param  Person  $person
     * @return Workload
     */
    private function calculate(array $person): array
    {
        $id = $person['id'];
        $p = $this->data->parameter(...);
        $age = $this->age($person['birth_on']);
        $band = $this->ageBand($age);
        $net = $band['net_hours'];
        $extra = $person['is_in_induction'] ? $p('induction_hours_per_lesson') : 0.0;

        $lessons = $positions = [];
        foreach ($this->allocations[$id] ?? [] as ['assignment' => $a, 'amount' => $amount]) {
            $row = ['id' => $a['id'], 'title' => $a['title'], 'amount' => $amount, 'unit' => $a['unit']];
            if ($a['group'] === 'position') {
                $hours = $this->guideHours($a, $amount);
                $positions[] = $row + ['percent' => self::divide($hours, $net) * 100, 'hours' => $hours, 'employment_type' => $this->employmentType($a)];
            } else {
                $annual = $this->convert($a, $amount, 'weekly_lessons');
                $factor = ($a['hours_factor'] ?? $p('hours_per_annual_lesson')) + $extra;
                $lessons[] = $row + ['lessons' => $annual, 'factor' => $factor, 'hours' => $annual * $factor, 'employment_type' => $this->employmentType($a)];
            }
        }
        $classes = array_map(fn (array $class): array => [
            'class_id' => $class['id'], 'code' => $class['code'],
            'hours' => $class['teachers'][$id] ?? $p('class_teacher_hours') / count($class['teachers']),
            'is_shared' => count($class['teachers']) > 1,
            'lessons_in_class' => $this->lessonsInClass[$id][$class['id']] ?? 0.0,
        ], $this->classesOf[$id] ?? []);
        $duties = [];
        foreach ($this->data->duties as $duty) {
            $hours = $this->dutyHours($duty, $id);
            if ($hours != 0.0) {
                $duties[] = ['id' => $duty['id'], 'name' => $duty['name'], 'area' => $duty['area'], 'funding_type' => $duty['funding_type'], 'hours' => $hours, 'is_compensated' => $duty['is_compensated'], 'is_custodianship' => $duty['is_custodianship']];
            }
        }

        $teachingHours = self::sum($lessons, 'hours');
        $municipalHours = self::sum(array_filter($lessons, fn (array $x): bool => $x['employment_type'] !== 'cantonal'), 'hours');
        $classHours = self::sum($classes, 'hours');
        $additional = self::sum(array_filter($duties, fn (array $d): bool => $d['funding_type'] === 'additional' && ! $d['is_compensated']), 'hours');
        $compensated = self::sum(array_filter($duties, fn (array $d): bool => $d['is_compensated']), 'hours');
        $assigned = $teachingHours + $classHours + $additional;
        $allowances = array_combine(array_keys(self::AREAS), array_map(fn (string $area): float => $p("{$area}_allowance_hours"), array_keys(self::AREAS)));
        $allowance = array_sum($allowances);

        // Beschäftigungsgrad × Netto-Jahresarbeitszeit = Unterricht + Klassenlehrperson + Zusatz + Beschäftigungsgrad × Pauschalen
        $degree = max(0.0, self::divide($assigned, $net - $allowance));
        $netHours = $degree * $net;
        $percent = $degree * 100;
        $municipal = $assigned > 0 ? $percent * $municipalHours / $assigned : 0.0;
        $areas = [];
        foreach ($allowances as $area => $hours) {
            $areas[$area] = ['target' => $hours * $degree, 'planned' => self::sum(array_filter($duties, fn (array $d): bool => $d['funding_type'] === 'allowance' && $d['area'] === $area), 'hours')];
        }
        $flex = self::sum(array_filter($duties, fn (array $d): bool => $d['funding_type'] === 'allowance' && $d['area'] === 'flex'), 'hours');
        $free = array_sum(array_map(fn (array $area): float => max(0.0, $area['target'] - $area['planned']), $areas));
        $share = self::divide($teachingHours, $netHours) * 100;
        $agreed = null;
        if ($person['agreed_workload_percent'] !== null) {
            $part = $person['agreed_workload_percent'] / 100;
            $target = $part * $net;
            $actual = $assigned + $part * $allowance;
            $agreed = ['percent' => $person['agreed_workload_percent'], 'target_hours' => $target, 'actual_hours' => $actual, 'difference_hours' => $actual - $target];
        }
        $otherPercent = self::sum($positions, 'percent');
        $isTeaching = $lessons !== [] || $classes !== [] || $duties !== [] || ($agreed !== null && $agreed['percent'] > 0);

        return [
            'net_annual_hours' => $net, 'vacation_days' => $band['vacation_days'], 'age' => $age,
            'lessons' => self::sum($lessons, 'lessons'), 'factor' => $p('hours_per_annual_lesson') + $extra,
            'teaching_hours' => $teachingHours, 'class_teacher_hours' => $classHours, 'additional_hours' => $additional, 'compensated_hours' => $compensated,
            'net_hours' => $netHours, 'teaching_share_percent' => $share, 'workload_percent' => $percent,
            'municipal_percent' => $municipal, 'cantonal_percent' => $percent - $municipal,
            'other_percent' => $otherPercent, 'other_hours' => self::sum($positions, 'hours'), 'total_percent' => $percent + $otherPercent,
            'flex_hours' => $flex, 'reserve_hours' => $free - $flex, 'areas' => $areas, 'agreed' => $agreed,
            'assignments' => $lessons, 'positions' => $positions, 'class_teacher' => $classes,
            'duties' => array_map(fn (array $d): array => ['id' => $d['id'], 'name' => $d['name'], 'area' => $d['area'], 'funding_type' => $d['funding_type'], 'hours' => $d['hours'], 'is_compensated' => $d['is_compensated']], $duties),
            'findings' => $isTeaching ? $this->findings($percent, $netHours, $share, $agreed, $classes, $areas, $flex, $free, $duties) : [],
        ];
    }

    /**
     * Prüfregeln mit Rechtsgrundlage (ST-Z20).
     *
     * @param  array{percent: float, target_hours: float, actual_hours: float, difference_hours: float}|null  $agreed
     * @param  list<array{class_id: string, code: string, hours: float, is_shared: bool, lessons_in_class: float}>  $classes
     * @param  array<string, Area>  $areas
     * @param  list<array{name: string, hours: float, is_compensated: bool, is_custodianship: bool, ...}>  $duties
     * @return list<Finding>
     */
    private function findings(float $percent, float $netHours, float $share, ?array $agreed, array $classes, array $areas, float $flex, float $free, array $duties): array
    {
        $p = $this->data->parameter(...);
        $n = Number::format(...);
        $findings = [];
        $add = function (string $key, string $text, string $act, string $paragraph, string $note = '') use (&$findings): void {
            $findings[] = ['key' => $key, 'text' => $text, 'law' => ['act' => $act, 'paragraph' => $paragraph, 'note' => $note]];
        };
        if ($percent < $p('minimum_workload_percent') - 0.05) {
            $add('minimum_workload', "Beschäftigungsgrad unter {$n($p('minimum_workload_percent'))} % (Mindestpensum in der Regel)", 'LPG', '6', 'Abs. 1');
        }
        if ($percent > $p('maximum_workload_percent') + 0.05) {
            $add('maximum_workload', "Beschäftigungsgrad über {$n($p('maximum_workload_percent'))} %", 'LPVO', '9');
        }
        if ($netHours > 0 && $share < $p('minimum_teaching_share_percent')) {
            $add('teaching_share', "Nur {$n($share)} % der Netto-Arbeitszeit im Unterricht, verlangt sind {$n($p('minimum_teaching_share_percent'))} %", 'LPG', '6', 'Abs. 2');
        }
        if ($agreed !== null && abs($agreed['difference_hours']) > 5) {
            $sign = $agreed['difference_hours'] > 0 ? '+' : '−';
            $add('agreed_workload', "Zuteilung weicht vom vereinbarten Beschäftigungsgrad ({$n($agreed['percent'])} %) um {$sign}{$n(abs($agreed['difference_hours']))} h ab", 'LPVO', '9');
        }
        foreach ($classes as $class) {
            if ($class['lessons_in_class'] < $p('class_teacher_minimum_lessons')) {
                $add('class_teacher_lessons', "Klassenlehrperson {$class['code']}: nur {$n($class['lessons_in_class'])} WL in der Klasse (mindestens {$n($p('class_teacher_minimum_lessons'))})", 'LPVO', '10 f');
            }
        }
        foreach ($areas as $key => $area) {
            if ($area['planned'] > $area['target'] + 0.5) {
                $add('area_'.$key, 'Bereich '.self::AREAS[$key].": {$n($area['planned'])} h verplant, Pauschale nur {$n($area['target'])} h", 'LPVO', ['school' => '10 a', 'collaboration' => '10 b', 'training' => '10 c'][$key]);
            }
        }
        if ($flex > $free + 0.5) {
            $add('flex', "Flexible Aufgaben ({$n($flex)} h) übersteigen die nicht zugewiesene Zeit ({$n($free)} h)", 'LPVO', '10', 'Abs. 1');
        }
        foreach ($duties as $duty) {
            if ($duty['is_custodianship'] && ! $duty['is_compensated'] && $duty['hours'] > $p('custodian_maximum_hours')) {
                $add('custodianship', "{$duty['name']}: über {$n($p('custodian_maximum_hours'))} h, zusätzlich entschädigen", 'LPVO', '2 f');
            }
        }

        return $findings;
    }

    // ------------------------------------------------------------------ Ressourcen und Freigabe (ST-E, ST-F)

    /**
     * Mehrferien in Jahresstunden (ST-E6): Mit höherem Ferienanspruch ist die Netto-Jahresarbeitszeit tiefer, dieselbe
     * Zuteilung ergibt darum einen höheren Beschäftigungsgrad (ST-Z18). Gezählt wird nur diese Differenz, sie steht in
     * keiner anderen Ressource.
     */
    public function extraVacationHours(string $personId): float
    {
        $workload = $this->workload($personId);
        $full = $this->data->parameter('full_time_hours');
        $allowance = array_sum(array_map(fn (string $area): float => $this->data->parameter("{$area}_allowance_hours"), array_keys(self::AREAS)));
        $assigned = $workload['teaching_hours'] + $workload['class_teacher_hours'] + $workload['additional_hours'];
        $regular = max(0.0, self::divide($assigned, $full - $allowance)) + self::divide($workload['other_hours'], $full);

        return max(0.0, $workload['total_percent'] / 100 - $regular) * $full;
    }

    /** @return array<string, float> Verbrauch einer Person je Ressource, in der Einheit der Ressource */
    public function personResources(string $personId): array
    {
        $usage = [];
        foreach ($this->allocations[$personId] ?? [] as ['assignment' => $assignment, 'amount' => $amount]) {
            $resource = $this->data->resources[$assignment['resource_id'] ?? ''] ?? null;
            if ($resource !== null) {
                $usage[$resource['id']] = ($usage[$resource['id']] ?? 0.0) + $this->convert($assignment, $amount, $resource['unit']);
            }
        }
        foreach ($this->data->duties as $duty) {
            $resource = $this->data->resources[$duty['resource_id'] ?? ''] ?? null;
            if ($resource !== null && array_key_exists($personId, $duty['participants'])) {
                $usage[$resource['id']] = ($usage[$resource['id']] ?? 0.0) + $this->hoursTo($this->dutyHours($duty, $personId), $resource['unit']);
            }
        }
        foreach ($this->data->resources as $resource) {
            if ($resource['code'] === Defaults::EXTRA_VACATION && ($hours = $this->extraVacationHours($personId)) > 0) {
                $usage[$resource['id']] = ($usage[$resource['id']] ?? 0.0) + $this->hoursTo($hours, $resource['unit']);
            }
        }

        return $usage;
    }

    /**
     * Budget, Bedarf und Verplant je Ressource. Mit $released zählen nur die freigegebenen Stände (Sicht Schulverwaltung).
     *
     * @param  array<string, Snapshot>|null  $released  Person → eingefrorener Stand
     * @return array<string, array{budget: float, required: float, planned: float, balance: float, items: list<array{person_id: string, amount: float}>}>
     */
    public function resources(?array $released = null): array
    {
        $required = $planned = $items = [];
        foreach ($this->data->assignments as $assignment) {
            $id = $assignment['resource_id'] ?? '';
            if (isset($this->data->resources[$id])) {
                $required[$id] = ($required[$id] ?? 0.0) + $this->convert($assignment, self::target($assignment), $this->data->resources[$id]['unit']);
            }
        }
        foreach ($this->data->duties as $duty) {
            $id = $duty['resource_id'] ?? '';
            if (isset($this->data->resources[$id])) {
                foreach (array_keys($duty['participants']) as $personId) {
                    $required[$id] = ($required[$id] ?? 0.0) + $this->hoursTo($this->dutyHours($duty, $personId), $this->data->resources[$id]['unit']);
                }
            }
        }
        foreach (array_keys($this->data->people) as $personId) {
            foreach ($released === null ? $this->personResources($personId) : ($released[$personId]['resources'] ?? []) as $id => $amount) {
                if ($amount != 0.0) {
                    $planned[$id] = ($planned[$id] ?? 0.0) + $amount;
                    $items[$id][] = ['person_id' => $personId, 'amount' => $amount];
                }
            }
        }
        $rows = [];
        foreach ($this->data->resources as $id => $resource) {
            if ($resource['code'] === Defaults::EXTRA_VACATION) {
                foreach (array_keys($this->data->people) as $personId) {
                    $required[$id] = ($required[$id] ?? 0.0) + $this->hoursTo($this->extraVacationHours($personId), $resource['unit']);
                }
            }
            $budget = $this->budget($resource);
            $rows[$id] = ['budget' => $budget, 'required' => $required[$id] ?? 0.0, 'planned' => $planned[$id] ?? 0.0, 'balance' => $budget - ($planned[$id] ?? 0.0), 'items' => $items[$id] ?? []];
        }

        return $rows;
    }

    /** VZE einer Menge in der Einheit einer Ressource (ST-P9): WL über die Lektionen je VZE, sonst über die Jahresstunden. */
    public function toFte(float $amount, string $unit): float
    {
        return match ($unit) {
            'weekly_lessons' => self::divide($amount, $this->data->parameter('lessons_per_fte')),
            'percent' => $amount / 100,
            'weekly_hours' => self::divide($amount * $this->data->parameter('school_weeks'), $this->data->parameter('full_time_hours')),
            'hours' => self::divide($amount, $this->data->parameter('full_time_hours')),
            default => $amount,
        };
    }

    /**
     * Stand einer Person, wie er bei der Freigabe eingefroren wird.
     *
     * @return Snapshot
     */
    public function snapshot(string $personId): array
    {
        $w = $this->workload($personId);
        $units = ['weekly_lessons' => 'WL', 'percent' => '%', 'weekly_hours' => 'WStd'];
        $items = [
            ...array_map(fn (array $x): string => "{$x['title']} (".Number::format($x['amount'], 2)." {$units[$x['unit']]})", [...$w['assignments'], ...$w['positions']]),
            ...array_map(fn (array $x): string => "Klassenlehrperson {$x['code']} (".Number::format($x['hours']).' h)', $w['class_teacher']),
            ...array_map(fn (array $x): string => "{$x['name']} (".Number::format(round($x['hours'])).' h)', $w['duties']),
        ];
        sort($items);

        return [
            'lessons' => round($w['lessons'], 2),
            'hours' => (int) round($w['teaching_hours'] + $w['class_teacher_hours'] + $w['additional_hours'] + $w['other_hours']),
            'workload_percent' => round($w['total_percent'], 1),
            'resources' => array_map(fn (float $x): float => round($x, 4), $this->personResources($personId)),
            'items' => $items,
        ];
    }

    /**
     * Vergleich des freigegebenen mit dem aktuellen Stand (ST-F4).
     *
     * @param  Snapshot  $released
     * @param  Snapshot  $current
     * @return array{is_changed: bool, released: Snapshot, current: Snapshot, added: list<string>, removed: list<string>}
     */
    public static function compare(array $released, array $current): array
    {
        return [
            'is_changed' => round((float) $released['lessons'], 2) !== round((float) $current['lessons'], 2) || (int) $released['hours'] !== (int) $current['hours'] || $released['items'] !== $current['items'],
            'released' => $released,
            'current' => $current,
            'added' => array_values(array_diff($current['items'], $released['items'])),
            'removed' => array_values(array_diff($released['items'], $current['items'])),
        ];
    }

    // ------------------------------------------------------------------ Tagesstrukturen (ST-K2, ST-K3)

    /** @return array{offerings: array<string, array{staff: int, duration_hours: float, annual_hours: float}>, target_hours: float, target_percent: float, planned_percent: float} */
    public function care(): array
    {
        $p = $this->data->parameter(...);
        $rows = [];
        foreach ($this->data->offerings as $offering) {
            $minutes = fn (string $time): int => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
            $duration = ($minutes($offering['ends_at_time']) - $minutes($offering['starts_at_time'])) / 60;
            $staff = (int) max($p('care_minimum_staff'), ceil(self::divide($offering['child_count'], $p('care_ratio'))));
            $rows[$offering['id']] = ['staff' => $staff, 'duration_hours' => $duration, 'annual_hours' => $staff * $duration * $p('school_weeks')];
        }
        $target = array_sum(array_column($rows, 'annual_hours'));
        $planned = 0.0;
        foreach ($this->data->assignments as $assignment) {
            if (($this->data->resources[$assignment['resource_id'] ?? '']['code'] ?? null) === 'care') {
                $planned += self::divide($this->guideHours($assignment, self::allocated($assignment)), $p('care_annual_hours')) * 100;
            }
        }

        return ['offerings' => $rows, 'target_hours' => $target, 'target_percent' => self::divide($target, $p('care_annual_hours')) * 100, 'planned_percent' => $planned];
    }

    private static function divide(float $a, float $b): float
    {
        return $b == 0.0 ? 0.0 : $a / $b;
    }

    /** @param  array<array-key, array<string, mixed>>  $rows */
    private static function sum(array $rows, string $key): float
    {
        return (float) array_sum(array_column($rows, $key));
    }
}
