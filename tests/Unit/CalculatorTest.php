<?php

namespace Tests\Unit;

use App\Planning\Calculator;
use App\Planning\PlanData;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Referenztest gegen den Prototyp (STF-NF-05, STF-P-02); Werte aus scripts/referenzwerte.mjs. */
final class CalculatorTest extends TestCase
{
    private const DELTA = 0.000001;

    /** @var array{input: array<string, mixed>, expected: array<string, mixed>}|null */
    private static ?array $reference = null;

    /** @return array{input: array<string, mixed>, expected: array<string, mixed>} */
    private static function reference(): array
    {
        return self::$reference ??= json_decode((string) file_get_contents(__DIR__.'/../fixtures/reference.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @param  array<string, mixed>  $changes */
    private static function calculator(array $changes = []): Calculator
    {
        return new Calculator(new PlanData(...array_replace_recursive(self::reference()['input'], $changes)));
    }

    public function test_stellenplan_wie_im_prototyp(): void
    {
        $actual = self::calculator()->staffing();
        foreach (self::reference()['expected']['staffing'] as $key => $value) {
            $this->assertEqualsWithDelta($value, $actual[$key], self::DELTA, $key);
        }
    }

    /** @return iterable<string, array{string}> */
    public static function people(): iterable
    {
        foreach (array_keys(self::reference()['expected']['workloads']) as $id) {
            yield $id => [$id];
        }
    }

    #[DataProvider('people')]
    public function test_pensum_wie_im_prototyp(string $id): void
    {
        $expected = self::reference()['expected']['workloads'][$id];
        $calculator = self::calculator();
        $actual = $calculator->workload($id);
        foreach (['net_annual_hours', 'lessons', 'teaching_hours', 'class_teacher_hours', 'additional_hours', 'compensated_hours', 'workload_percent', 'municipal_percent', 'other_percent', 'total_percent', 'teaching_share_percent', 'flex_hours', 'reserve_hours'] as $key) {
            $this->assertEqualsWithDelta($expected[$key], $actual[$key], self::DELTA, $key);
        }
        foreach ($expected['areas'] as $area => $values) {
            $this->assertEqualsWithDelta($values, $actual['areas'][$area], self::DELTA, $area);
        }
        $this->assertEqualsWithDelta($expected['difference_hours'], $actual['agreed']['difference_hours'] ?? null, self::DELTA);
        $this->assertSame($expected['findings'], array_map(fn (array $finding): string => "{$finding['law']['act']} {$finding['law']['paragraph']}", $actual['findings']));
        foreach ($expected['resources'] as $resource => $amount) {
            $this->assertEqualsWithDelta($amount, $calculator->personResources($id)[$resource] ?? 0, self::DELTA, $resource);
        }
        $snapshot = $calculator->snapshot($id);
        foreach ($expected['snapshot'] as $key => $value) {
            $this->assertEqualsWithDelta($value, $snapshot[$key], self::DELTA, "Stand {$key}");
        }
    }

    public function test_ressourcen_wie_im_prototyp(): void
    {
        $actual = self::calculator()->resources();
        foreach (self::reference()['expected']['resources'] as $id => $values) {
            foreach ($values as $key => $value) {
                $this->assertEqualsWithDelta($value, $actual[$id][$key], self::DELTA, "{$id} {$key}");
            }
        }
    }

    public function test_klassengroessen_und_tagesstrukturen_wie_im_prototyp(): void
    {
        $calculator = self::calculator();
        $expected = self::reference()['expected'];
        $this->assertSame($expected['class_sizes'], array_map(fn (array $class): string => $calculator->classSize($class)['level'], $calculator->data->classes));
        $care = $calculator->care();
        $this->assertSame($expected['care']['staff'], array_column($care['offerings'], 'staff'));
        foreach (['target_hours', 'target_percent', 'planned_percent'] as $key) {
            $this->assertEqualsWithDelta($expected['care'][$key], $care[$key], self::DELTA, $key);
        }
    }

    public function test_sicht_der_schulverwaltung_zaehlt_nur_freigegebene_staende(): void
    {
        $calculator = self::calculator();
        $rows = $calculator->resources(['p1' => $calculator->snapshot('p1')]);
        $this->assertSame(['p1'], array_column($rows['pool']['items'], 'person_id'));
        $this->assertSame(0.0, $rows['care']['planned'] ?? $rows['betreuung']['planned']);
    }

    public function test_aenderung_nach_der_freigabe_wird_erkannt(): void
    {
        $released = self::calculator()->snapshot('p1');
        $this->assertFalse(Calculator::compare($released, self::calculator()->snapshot('p1'))['is_changed']);
        $changed = Calculator::compare($released, self::calculator(['assignments' => ['l1' => ['allocations' => ['p1' => 4]]]])->snapshot('p1'));
        $this->assertTrue($changed['is_changed']);
        $this->assertSame([['1A Deutsch (4 WL)'], ['1A Deutsch (5 WL)']], [$changed['added'], $changed['removed']]);
    }

    public function test_abweichende_stunden_und_entlastung_zaehlen(): void
    {
        $calculator = self::calculator(['duties' => ['g4' => ['participants' => ['p3' => 80]], 'g11' => ['participants' => ['p3' => null]]]]);
        $this->assertSame(80.0, (float) $calculator->dutyHours($calculator->data->duties['g4'], 'p3'));
        $this->assertSame(-10.0, (float) $calculator->dutyHours($calculator->data->duties['g11'], 'p3'));
    }

    public function test_mehrferien_sind_nur_die_differenz_zum_normalen_ferienanspruch(): void
    {
        $resource = ['id' => 'mf', 'code' => 'extra_vacation', 'name' => 'Mehrferien', 'unit' => 'percent', 'is_calculated' => false, 'is_cantonal' => false, 'budget' => 10.0];
        $id = array_find(array_keys(self::reference()['input']['people']), fn (string $id): bool => self::calculator()->workload($id)['workload_percent'] > 0);
        $at = fn (string $birth): Calculator => self::calculator(['resources' => ['mf' => $resource], 'people' => [$id => ['birth_on' => $birth]]]);
        $year = (int) self::calculator()->data->parameter('reference_year');
        $young = $at(($year - 40).'-01-01');
        $old = $at(($year - 62).'-01-01');
        $difference = $old->workload($id)['total_percent'] - $young->workload($id)['total_percent'];
        $this->assertGreaterThan(0, $difference);
        $this->assertArrayNotHasKey('mf', $young->personResources($id));
        $this->assertEqualsWithDelta($difference, $old->personResources($id)['mf'], self::DELTA);
        $row = $old->resources()['mf'];
        $this->assertEqualsWithDelta($row['required'], $row['planned'], self::DELTA);
        $this->assertEqualsWithDelta(10 - $row['planned'], $row['balance'], self::DELTA);
    }

    public function test_ohne_geburtsdatum_gilt_die_hoechste_jahresarbeitszeit(): void
    {
        $this->assertSame(1890.0, (float) self::calculator()->ageBand(null)['net_hours']);
    }
}
