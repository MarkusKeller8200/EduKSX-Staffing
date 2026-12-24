<?php

namespace App\Workbook;

use App\Enums\Unit;
use App\Models\Assignment;
use App\Models\JobDuty;
use App\Models\StaffMember;
use App\Planning\Calculator;
use App\Services\PlanView;

/** Export der Planung als Excel-Datei (STF-F-23): je Bereich ein Blatt mit echten Zahlen, ohne interne Bemerkungen. */
final class PlanWorkbook
{
    private const STAFFING = [
        'fte' => 'VZE Berufsauftrag', 'lessons' => 'Wochenlektionen', 'principal_fte' => 'VZE Schulleitung', 'pool_fte' => 'VZE Gestaltungspool',
        'pool_lessons' => 'WL Gestaltungspool', 'coordination_fte' => 'VZE Koordination', 'therapy_maximum_fte' => 'VZE Therapien höchstens', 'gsl_lessons' => 'WL DaZ', 'classes_fte' => 'VZE nach Lektionentafel',
    ];

    public static function build(PlanView $view): string
    {
        $calculator = $view->calculator;
        $data = $calculator->data;
        $name = fn (string $id): string => $data->people[$id]['name'] ?? '';
        $workbook = new PlainXlsx;

        $staffing = $calculator->staffing();
        $workbook->sheet('Stellenplan', ['Grösse', 'Wert'], array_map(fn (string $key): array => self::row(self::STAFFING[$key], PlanView::round($staffing[$key])), array_keys(self::STAFFING)));

        $workbook->sheet('Klassen', ['Klasse', 'Jahrgang', 'Abteilung', 'Schüler:innen', 'Klassenlehrpersonen', 'WL Soll', 'WL zugeteilt'], array_values(array_map(function (array $class) use ($calculator, $name): array {
            $lessons = $calculator->classLessons($class['id']);

            return self::row($class['code'], $class['grade'], $class['track'], $class['student_count'], implode(', ', array_map($name, array_keys($class['teachers']))), PlanView::round($lessons['teacher_target']), PlanView::round($lessons['teacher_allocated']));
        }, $data->classes)));

        $rows = [];
        $groups = Assignment::query()->where('staffing_plan_id', $view->plan->id)->get()->keyBy('id');
        foreach ($data->assignments as $id => $assignment) {
            foreach ($assignment['allocations'] !== [] ? $assignment['allocations'] : ['' => 0.0] as $personId => $amount) {
                $rows[] = self::row($groups[$id]->assignment_group->label(), $assignment['title'], Unit::from($assignment['unit'])->label(), PlanView::round(Calculator::target($assignment)), $name((string) $personId), PlanView::round($amount), $data->resources[$assignment['resource_id'] ?? '']['name'] ?? '');
            }
        }
        $workbook->sheet('Einsätze', ['Gruppe', 'Bezeichnung', 'Einheit', 'Soll', 'Person', 'Menge', 'Ressource'], $rows);

        $types = StaffMember::query()->where('staffing_plan_id', $view->plan->id)->get()->keyBy('id');
        $workbook->sheet('Personen', ['Name', 'Kürzel', 'Art', 'Anstellung', 'WL', 'Unterricht h', 'Klassenlehrperson h', 'Zusätzlich h', 'Pensum %', 'Weitere %', 'Total %', 'Vereinbart %'], array_map(fn (array $w): array => self::row(
            $w['name'], $w['short_name'], $types[$w['staff_member_id']]->staff_type->label(), $types[$w['staff_member_id']]->employment_type->label(), $w['lessons'], $w['teaching_hours'], $w['class_teacher_hours'], $w['additional_hours'], $w['workload_percent'], $w['other_percent'], $w['total_percent'], $w['agreed']['percent'] ?? null,
        ), $view->workloads()));

        $workbook->sheet('Präsenzliste', ['Name', 'Kürzel', 'Art', 'Unterschrift'], array_map(fn (array $w): array => self::row($w['name'], $w['short_name'], $types[$w['staff_member_id']]->staff_type->label(), null), $view->workloads()));

        $rows = [];
        $areas = JobDuty::query()->where('staffing_plan_id', $view->plan->id)->get()->keyBy('id');
        foreach ($data->duties as $duty) {
            foreach (array_keys($duty['participants']) as $personId) {
                $rows[] = self::row($areas[$duty['id']]->area->label(), $duty['name'], $areas[$duty['id']]->funding_type->label(), $name((string) $personId), PlanView::round($calculator->dutyHours($duty, (string) $personId)));
            }
        }
        $workbook->sheet('Berufsauftrag', ['Bereich', 'Aufgabe', 'Art', 'Person', 'Stunden'], $rows);

        $workbook->sheet('Ressourcen', ['Ressource', 'Einheit', 'Budget', 'Bedarf', 'Verplant', 'Saldo', 'Freigegeben'], array_map(fn (array $r): array => self::row($r['name'], Unit::from($r['unit'])->label(), $r['budget'], $r['required'], $r['planned'], $r['balance'], $r['released']), $view->resources()));

        return $workbook->build();
    }

    /** @return array{cells: list<string|int|float|null>, bold: bool} */
    private static function row(string|int|float|null ...$cells): array
    {
        return ['cells' => array_values($cells), 'bold' => false];
    }
}
