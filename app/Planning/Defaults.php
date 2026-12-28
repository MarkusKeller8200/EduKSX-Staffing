<?php

namespace App\Planning;

use App\Enums\SchoolLevel;
use App\Enums\Unit;
use App\Models\Deadline;
use App\Models\DossierCategory;
use App\Models\LessonTable;
use App\Models\PlanningParameter;
use App\Models\PlanResource;
use App\Models\SchoolYear;
use App\Models\StaffingPlan;
use App\Models\Subject;

/**
 * Startwerte nach den Vorgaben des Kantons Zürich (ANFORDERUNGEN-STAFFING §2). Alle Werte sind ZU PRÜFEN (STF-P-01):
 * Bis die Schulverwaltung sie mit dem Original abgleicht, zeigt die Oberfläche einen Hinweis (is_verified).
 */
final class Defaults
{
    public const SOURCE = 'Weisung VZE 2026/27, Handbuch Berufsauftrag 2024, LPVO, VSV § 21; ZU PRÜFEN';

    private const COMMON = [
        'hours_per_annual_lesson' => 58, 'induction_hours_per_lesson' => 1.5, 'class_teacher_hours' => 100, 'school_allowance_hours' => 60, 'collaboration_allowance_hours' => 50, 'training_allowance_hours' => 30,
        'gross_annual_hours' => 2184, 'full_time_hours' => 1890, 'minimum_workload_percent' => 35, 'maximum_workload_percent' => 100, 'minimum_teaching_share_percent' => 60, 'class_teacher_minimum_lessons' => 0, 'custodian_maximum_hours' => 50,
        'lessons_per_fte' => 27.3, 'principal_base_fte' => 0.204, 'principal_per_fte' => 0.041, 'principal_large_per_25_fte' => 0.128, 'design_pool_per_fte' => 0.028, 'coordination_per_fte' => 0, 'gsl_first_year_lessons' => 2, 'gsl_following_year_lessons' => 0.625,
        'substitute_pool_maximum_weeks' => 14, 'care_ratio' => 12, 'care_minimum_staff' => 2, 'school_weeks' => 39, 'care_annual_hours' => 2000,
    ];

    private const LEVELS = [
        'kindergarten' => ['base_value' => 22.41, 'correction_factor' => 1.031, 'therapy_max_per_100_students' => 0.6, 'gsl_first_year_lessons' => 0.625, 'maximum_class_sizes' => ['' => 21]],
        'primary' => ['base_value' => 17.65, 'correction_factor' => 1.031, 'therapy_max_per_100_students' => 0.4, 'maximum_class_sizes' => ['' => 25]],
        'secondary' => ['base_value' => 16.88, 'correction_factor' => 1.032, 'therapy_max_per_100_students' => 0.1, 'class_teacher_minimum_lessons' => 6, 'coordination_per_fte' => 0.011, 'maximum_class_sizes' => ['A' => 25, 'B' => 23, 'C' => 18]],
    ];

    private const AGE_BANDS = [[20, 1873, 27], [49, 1890, 25], [59, 1873, 27], [200, 1831, 32]];

    private const SUBJECTS = [
        'D' => 'Deutsch', 'E' => 'Englisch', 'F' => 'Französisch', 'Ma' => 'Mathematik', 'NT' => 'Natur und Technik', 'RZG' => 'Räume, Zeiten, Gesellschaften', 'WAH' => 'Wirtschaft, Arbeit, Haushalt', 'RKE' => 'Religionen, Kulturen, Ethik',
        'BG' => 'Bildnerisches Gestalten', 'Mu' => 'Musik', 'BS' => 'Bewegung und Sport', 'MI' => 'Medien und Informatik', 'TTG' => 'Textiles und Technisches Gestalten', 'BO' => 'Berufliche Orientierung', 'PU' => 'Projektunterricht',
        'KOM' => 'Wahlfächer (kommunal)', 'TT' => 'Teamteaching', 'IF' => 'Integrative Förderung', 'DaZ' => 'Deutsch als Zweitsprache',
    ];

    /** Kürzel → Name, VZE, Lektionen der Klasse, Pflichtlektionen, kommunale Lektionen, Bemerkung, Fächer (true = Halbklassen) */
    private const LESSON_TABLES = [
        '1' => ['1. Sek (A/B)', 1.39, 38, '35', 0, null, ['D' => 5, 'E' => 3, 'F' => 3, 'Ma' => 6, 'NT' => 3, 'RZG' => 3, 'WAH' => [3, true], 'RKE' => 2, 'BG' => 2, 'Mu' => 1, 'BS' => 3, 'MI' => 1]],
        '2' => ['2. Sek (A/B)', 1.36, 37, '34', 0, null, ['D' => 5, 'E' => 3, 'F' => 3, 'Ma' => 6, 'NT' => 3, 'RZG' => 3, 'TTG' => [3, true], 'RKE' => 1, 'BG' => 2, 'Mu' => 1, 'BS' => 3, 'BO' => 1]],
        '3A' => ['3. Sek A', 0.81, 22, '32–36', 3, 'vereinfacht, ZU PRÜFEN', ['D' => 4, 'E' => 2, 'F' => 3, 'Ma' => 4, 'NT' => 3, 'BS' => 3, 'MI' => 1, 'PU' => 2]],
        '3B' => ['3. Sek B', 0.84, 23, '32–36', 3, 'vereinfacht, ZU PRÜFEN', ['D' => 4, 'E' => 3, 'F' => 3, 'Ma' => 4, 'NT' => 3, 'BS' => 3, 'MI' => 1, 'PU' => 2]],
    ];

    /** Schlüssel → Name, Einheit, berechnet, kantonal */
    private const RESOURCES = [
        'teaching' => ['VZE Berufsauftrag (Unterricht und IF)', Unit::WeeklyLessons, true, true],
        'pool' => ['Gestaltungspool', Unit::WeeklyLessons, true, true],
        'municipal_lessons' => ['Kommunale Lektionen und Wahlfächer', Unit::WeeklyLessons, false, false],
        'gsl' => ['DaZ-Aufnahmeunterricht (ausserhalb VZE)', Unit::WeeklyLessons, true, false],
        'assistance' => ['Klassenassistenz (ausserhalb Berufsauftrag)', Unit::WeeklyHours, false, false],
        'principal' => ['Schulleitung (VZE Schulleitung)', Unit::Percent, true, true],
        'care' => ['Betreuung Tagesstrukturen (kommunal)', Unit::Percent, false, false],
        'municipal_staff' => ['Kommunale Anstellungen', Unit::Percent, false, false],
    ];

    /** Mehrbedarf wegen höherem Ferienanspruch (ST-E6), nur für Schulen, die das einschalten. */
    public const EXTRA_VACATION = 'extra_vacation';

    private const DOSSIER = [
        'Diplome, Weiterbildung, Fächer' => [false, ['Diplom oder Zertifikat']],
        'Anstellung, Urlaub, Abwesenheit' => [true, ['Dokument zur Anstellung', 'Urlaub oder Abwesenheit']],
        'Mitarbeitendenbeurteilung' => [false, ['Mitarbeitendenbeurteilung Lehrperson', 'Mitarbeitendenbeurteilung Fachperson Sonderpädagogik', 'Zielvereinbarung', 'Vertiefte Beurteilung']],
        'Besuche, Gespräche, Notizen' => [false, ['Probezeit: Zwischengespräch', 'Probezeit: Schlussgespräch', 'Unterrichtsbesuch', 'Therapie- oder Förderbesuch', 'Gespräch', 'Notiz']],
        'Weitere Unterlagen' => [false, ['Weitere Unterlage']],
    ];

    /** Tag im Schuljahr davor bzw. im Kalenderjahr des Beginns, Titel, Zuständig, Rechtsgrundlage (ST-Z22) */
    private const DEADLINES = [
        [-1, '09-15', 'Stichtag Schülerzahlen (Bildungsstatistik)', 'Schulverwaltung', null],
        [-1, '12-18', 'Beschäftigungsgrad mit den Lehrpersonen klären, Pensenumfrage abschliessen', 'Schulleitung', 'LPVO § 9'],
        [0, '02-15', 'Stellenplan, Zusammenstellung VZE und VZE-Tool an das Volksschulamt', 'Schulverwaltung', 'LPVO § 2'],
        [0, '03-31', 'Arbeitszuweisung (Pensenvereinbarung)', 'Schulleitung', 'LPVO § 10'],
        [0, '06-30', 'Letzte Korrektur Schülerzahlen, Kredit und Umlagerung Therapie nach IF', 'Schulverwaltung', null],
        [0, '07-09', 'Klassenbildung vor den Sommerferien abschliessen', 'Schulleitung', null],
        [0, '09-30', 'Nicht besetzte Ressourcen melden', 'Schulverwaltung', 'LPG § 3'],
    ];

    public static function subjects(): void
    {
        $order = 0;
        foreach (self::SUBJECTS as $code => $name) {
            Subject::query()->create(['code' => $code, 'name' => $name, 'sort_order' => $order += 10]);
        }
    }

    public static function dossier(): void
    {
        $order = 0;
        foreach (self::DOSSIER as $name => [$isEmployment, $templates]) {
            $category = DossierCategory::query()->create(['name' => $name, 'is_employment' => $isEmployment, 'sort_order' => $order += 10]);
            foreach ($templates as $title) {
                $category->templates()->create(['title' => $title]);
            }
        }
    }

    /** Vorgaben, Lektionentafeln der Sekundarstufe und Fristen eines Schuljahrs; Bestehendes bleibt unverändert. */
    public static function schoolYear(SchoolYear $year): void
    {
        $start = (int) substr($year->starts_on, 0, 4);
        foreach (SchoolLevel::cases() as $level) {
            if (PlanningParameter::query()->where('school_year_id', $year->id)->where('school_level', $level->value)->exists()) {
                continue;
            }
            $parameters = PlanningParameter::query()->create([...self::COMMON, ...self::LEVELS[$level->value], 'school_year_id' => $year->id, 'school_level' => $level, 'canton' => 'ZH', 'reference_year' => $start, 'source' => self::SOURCE]);
            foreach (self::AGE_BANDS as [$age, $hours, $days]) {
                $parameters->ageBands()->create(['maximum_age' => $age, 'net_hours' => $hours, 'vacation_days' => $days]);
            }
        }
        if (! LessonTable::query()->where('school_year_id', $year->id)->exists()) {
            $subjects = Subject::query()->pluck('id', 'code');
            foreach (self::LESSON_TABLES as $code => [$name, $fte, $lessons, $compulsory, $municipal, $remark, $entries]) {
                $table = LessonTable::query()->create(['school_year_id' => $year->id, 'code' => (string) $code, 'name' => $name, 'fte' => $fte, 'class_lessons' => $lessons, 'compulsory_lessons' => $compulsory, 'municipal_lessons' => $municipal, 'remark' => $remark]);
                foreach ($entries as $subject => $entry) {
                    [$count, $isHalfClass] = is_array($entry) ? $entry : [$entry, false];
                    if (isset($subjects[$subject])) {
                        $table->subjects()->create(['subject_id' => $subjects[$subject], 'weekly_lessons' => $count, 'is_half_class' => $isHalfClass]);
                    }
                }
            }
        }
        if (! Deadline::query()->where('school_year_id', $year->id)->exists()) {
            foreach (self::DEADLINES as [$offset, $day, $title, $role, $law]) {
                Deadline::query()->create(['school_year_id' => $year->id, 'due_on' => ($start + $offset).'-'.$day, 'title' => $title, 'responsible_role' => $role, 'law_reference' => $law]);
            }
        }
    }

    /** Ressourcentypen einer neuen Planung (ST-E1). */
    public static function resources(StaffingPlan $plan): void
    {
        $order = 0;
        foreach (self::RESOURCES as $code => [$name, $unit, $isCalculated, $isCantonal]) {
            PlanResource::query()->create(['staffing_plan_id' => $plan->id, 'code' => $code, 'name' => $name, 'unit' => $unit, 'is_calculated' => $isCalculated, 'is_cantonal' => $isCantonal, 'budget' => $isCalculated ? null : 0, 'sort_order' => $order += 10]);
        }
        self::extraVacation($plan);
    }

    /** Ressource «Mehrferien», wenn die Schule sie führt und sie noch fehlt. */
    public static function extraVacation(StaffingPlan $plan): void
    {
        if (! $plan->school->has_extra_vacation_resource || PlanResource::query()->where('staffing_plan_id', $plan->id)->where('code', self::EXTRA_VACATION)->exists()) {
            return;
        }
        PlanResource::query()->create(['staffing_plan_id' => $plan->id, 'code' => self::EXTRA_VACATION, 'name' => 'Mehrferien (kommunaler Ausgleich)', 'unit' => Unit::Percent, 'is_calculated' => false, 'is_cantonal' => false, 'budget' => 0, 'sort_order' => 90]);
    }
}
