<?php

namespace App\Data;

use App\Enums\AbsenceReason;
use App\Enums\AbsenceStatus;
use App\Enums\AssignmentGroup;
use App\Enums\ChangeStatus;
use App\Enums\ClassTeacherWish;
use App\Enums\Continuation;
use App\Enums\DutyArea;
use App\Enums\DutyFunding;
use App\Enums\DutyRule;
use App\Enums\EmploymentType;
use App\Enums\Funding;
use App\Enums\PlanStatus;
use App\Enums\ReleaseStatus;
use App\Enums\ReviewStatus;
use App\Enums\ReviewType;
use App\Enums\Role;
use App\Enums\SchoolLevel;
use App\Enums\StaffType;
use App\Enums\SurveyStatus;
use App\Enums\Unit;
use EduKSX\Core\Data\DataClass;
use EduKSX\Core\Database\TableKind;

/**
 * Datenkatalog des Moduls (DB-Standard A3a, A8, B2): je Tabelle Art und Beschreibung, je Spalte Begriff, Datenklasse und
 * Werte. Daraus entstehen Historie, API-Ausgabe, Auskunft und die Prüfungen im Konformitätstest.
 */
final class StaffingTables
{
    private const I = DataClass::Internal;

    private const P = DataClass::Personal;

    private const S = DataClass::Sensitive;

    private const X = DataClass::Secret;

    /** Standardspalten, deren Klasse in allen Tabellen gleich ist. */
    private const STANDARD = ['id', 'organization_id', 'created_at', 'created_by_id', 'updated_at', 'updated_by_id', 'lock_version'];

    /**
     * @return array<string, array{kind: TableKind, table: array{0: string, 1: string, 2: string}, columns: array<string, array{0: DataClass, 1: string, 2?: string, 3?: class-string|array<string, string>}>}>
     */
    public static function all(): array
    {
        return [
            'organizations' => ['kind' => TableKind::Main, 'table' => ['Schulgemeinde', 'eine Zeile je Instanz', 'Kopie bis zur Anbindung an EduKSX-Connect'], 'columns' => [
                'name' => [self::I, 'Name der Schulgemeinde'],
                'platform_id' => [self::I, 'Plattform-ID', 'Kennung in EduKSX-Connect'],
            ]],
            'users' => ['kind' => TableKind::Organization, 'table' => ['Person und Konto', 'Mitarbeitende mit oder ohne Anmeldung', 'bis zur Anbindung an EduKSX-Connect und EduKSX-Ident'], 'columns' => [
                'platform_id' => [self::I, 'Plattform-ID', 'Kennung in EduKSX-Ident'],
                'name' => [self::P, 'Name'],
                'short_name' => [self::P, 'Kürzel', 'Anzeige in Matrix und Listen'],
                'email' => [self::P, 'E-Mail', 'nur zur Anmeldung; leer = Person ohne Konto'],
                'password' => [self::X, 'Passwort', 'nur als Hash'],
                'role' => [self::I, 'Rolle', 'bestimmt die Rechte', Role::class],
                'two_factor_secret' => [self::X, 'Schlüssel des zweiten Faktors', 'verschlüsselt'],
                'two_factor_recovery_codes' => [self::X, 'Wiederherstellungscodes', 'nur als Hash'],
                'two_factor_confirmed_at' => [self::I, 'Zweiter Faktor eingerichtet am'],
                'two_factor_last_step' => [self::I, 'Letzter Zeitschritt', 'verhindert die Wiederverwendung eines Codes'],
                'last_login_on' => [self::P, 'Letzte Anmeldung', 'nur das Datum'],
                'disabled_at' => [self::I, 'Gesperrt am'],
            ]],
            'schools' => ['kind' => TableKind::Organization, 'table' => ['Schule', 'Schulen der Schulgemeinde', 'bis zur Anbindung an EduKSX-Connect'], 'columns' => [
                'name' => [self::I, 'Name der Schule'],
                'short_name' => [self::I, 'Kurzname', 'Anzeige in der Kopfzeile'],
                'school_level' => [self::I, 'Schulstufe', 'bestimmt die kantonalen Parameter', SchoolLevel::class],
                'platform_id' => [self::I, 'Plattform-ID', 'Kennung in EduKSX-Connect'],
                'has_extra_vacation_resource' => [self::I, 'Mehrferien als Ressource', 'zeigt den Mehrbedarf wegen höherem Ferienanspruch bei den Ressourcen'],
            ]],
            'school_assignments' => ['kind' => TableKind::Organization, 'table' => ['Zuständigkeit für eine Schule', 'Schulen einer Schulleitung oder Leitung Tagesstrukturen', 'ohne Eintrag kein Zugriff auf eine Planung'], 'columns' => [
                'user_id' => [self::I, 'Person', 'Verweis auf das Konto'],
                'school_id' => [self::I, 'Schule', 'Verweis auf die Schule'],
            ]],
            'school_years' => ['kind' => TableKind::Organization, 'table' => ['Schuljahr', 'Beginn und Ende je Schuljahr', 'bis zur Anbindung an EduKSX-Connect'], 'columns' => [
                'name' => [self::I, 'Schuljahr', 'z. B. 2027/28'],
                'starts_on' => [self::I, 'Beginn', 'erster Tag, anstellungsrechtlich 1. August'],
                'ends_on' => [self::I, 'Ende', 'letzter Tag'],
                'platform_id' => [self::I, 'Plattform-ID', 'Kennung in EduKSX-Connect'],
            ]],
            'planning_parameters' => ['kind' => TableKind::Organization, 'table' => ['Kantonale Vorgaben', 'Werte je Schuljahr und Schulstufe', 'Grundlage aller Berechnungen; ändert nie frühere Schuljahre'], 'columns' => [
                'school_year_id' => [self::I, 'Schuljahr', 'Gültigkeit'],
                'school_level' => [self::I, 'Schulstufe', 'Gültigkeit', SchoolLevel::class],
                'canton' => [self::I, 'Kanton', 'Herkunft der Vorgaben'],
                'reference_year' => [self::I, 'Stichjahr', 'Beginn des Schuljahrs'],
                'hours_per_annual_lesson' => [self::I, 'Stunden je Jahreslektion', 'Unterricht, LPVO § 10'],
                'induction_hours_per_lesson' => [self::I, 'Zuschlag Berufseinführung', 'Stunden je Jahreslektion'],
                'class_teacher_hours' => [self::I, 'Klassenlehrperson', 'Stunden je Klasse, frei aufteilbar'],
                'school_allowance_hours' => [self::I, 'Pauschale Schule', 'Stunden bei 100 %'],
                'collaboration_allowance_hours' => [self::I, 'Pauschale Zusammenarbeit', 'Stunden bei 100 %'],
                'training_allowance_hours' => [self::I, 'Pauschale Weiterbildung', 'Stunden bei 100 %'],
                'gross_annual_hours' => [self::I, 'Brutto-Jahresarbeitszeit', 'Stunden bei 100 %'],
                'full_time_hours' => [self::I, 'Richtwert für 100 %', 'Umrechnung Stunden und Prozent'],
                'minimum_workload_percent' => [self::I, 'Mindestpensum', 'Prüfregel'],
                'maximum_workload_percent' => [self::I, 'Höchstpensum', 'Prüfregel'],
                'minimum_teaching_share_percent' => [self::I, 'Mindestanteil Unterricht', 'Prüfregel'],
                'class_teacher_minimum_lessons' => [self::I, 'Mindestlektionen Klassenlehrperson', 'Prüfregel'],
                'custodian_maximum_hours' => [self::I, 'Kustodie höchstens', 'Stunden im Berufsauftrag'],
                'lessons_per_fte' => [self::I, 'Wochenlektionen je VZE', 'Umrechnung'],
                'base_value' => [self::I, 'Basiswert', 'VZE-Formel'],
                'correction_factor' => [self::I, 'Korrekturfaktor', 'VZE-Formel'],
                'principal_base_fte' => [self::I, 'Schulleitung Sockel', 'VZE'],
                'principal_per_fte' => [self::I, 'Schulleitung je VZE', 'VZE'],
                'principal_large_per_25_fte' => [self::I, 'Schulleitung je 25 VZE', 'ab 25 VZE'],
                'design_pool_per_fte' => [self::I, 'Gestaltungspool je VZE', 'VZE'],
                'coordination_per_fte' => [self::I, 'Koordination Sek je VZE', 'VZE'],
                'therapy_max_per_100_students' => [self::I, 'Therapien höchstens', 'VZE je 100 Schüler:innen'],
                'gsl_first_year_lessons' => [self::I, 'DaZ 1. Jahr', 'WL je Schüler:in'],
                'gsl_following_year_lessons' => [self::I, 'DaZ Folgejahre', 'WL je Schüler:in'],
                'substitute_pool_maximum_weeks' => [self::I, 'Vikariat aus Gestaltungspool höchstens', 'Schulwochen'],
                'care_ratio' => [self::I, 'Betreuungsschlüssel', 'Kinder je Betreuungsperson'],
                'care_minimum_staff' => [self::I, 'Mindestbesetzung', 'Personen'],
                'school_weeks' => [self::I, 'Schulwochen', 'Wochenstunden und Jahr'],
                'care_annual_hours' => [self::I, 'Jahresarbeitszeit Betreuung', 'Stunden bei 100 %'],
                'maximum_class_sizes' => [self::I, 'Höchstzahlen je Abteilung', 'VSV § 21'],
                'source' => [self::I, 'Quelle', 'z. B. Weisung und Fassung'],
                'is_verified' => [self::I, 'Mit Original abgeglichen', 'STF-P-01'],
            ]],
            'planning_parameter_age_bands' => ['kind' => TableKind::Organization, 'table' => ['Netto-Jahresarbeitszeit nach Alter', 'Stunden und Ferientage je Altersstufe', 'Pensum in Stunden je Person'], 'columns' => [
                'planning_parameter_id' => [self::I, 'Vorgaben', 'Verweis'],
                'maximum_age' => [self::I, 'Alter bis', 'Altersstufe'],
                'net_hours' => [self::I, 'Netto-Jahresarbeitszeit', 'Stunden bei 100 %'],
                'vacation_days' => [self::I, 'Ferientage', 'Anspruch'],
            ]],
            'subjects' => ['kind' => TableKind::Organization, 'table' => ['Fach', 'Fächer mit Kürzel', 'Klassenlektionen und Matrix'], 'columns' => [
                'code' => [self::I, 'Kürzel', 'z. B. Ma'],
                'name' => [self::I, 'Fach'],
                'sort_order' => [self::I, 'Reihenfolge'],
                'is_active' => [self::I, 'Aktiv', 'in Auswahllisten'],
            ]],
            'lesson_tables' => ['kind' => TableKind::Organization, 'table' => ['Lektionentafel', 'Wochenlektionen und VZE eines Jahrgangs', 'erzeugt die Klassenlektionen'], 'columns' => [
                'school_year_id' => [self::I, 'Schuljahr', 'Gültigkeit'],
                'code' => [self::I, 'Kürzel', 'z. B. 3A'],
                'name' => [self::I, 'Bezeichnung'],
                'fte' => [self::I, 'VZE je Klasse', 'Stellenplan'],
                'class_lessons' => [self::I, 'Wochenlektionen der Klasse', 'Soll der Schüler:innen'],
                'compulsory_lessons' => [self::I, 'Pflichtlektionen', 'Zahl oder Spanne'],
                'municipal_lessons' => [self::I, 'Kommunale Lektionen', 'zusätzlich zur Tafel'],
                'remark' => [self::I, 'Bemerkung', 'z. B. noch zu prüfen'],
            ]],
            'lesson_table_subjects' => ['kind' => TableKind::Organization, 'table' => ['Fach der Lektionentafel', 'Wochenlektionen je Fach', 'erzeugt je Klasse die Klassenlektionen'], 'columns' => [
                'lesson_table_id' => [self::I, 'Lektionentafel', 'Verweis'],
                'subject_id' => [self::I, 'Fach', 'Verweis'],
                'weekly_lessons' => [self::I, 'Wochenlektionen', 'Soll der Schüler:innen'],
                'is_half_class' => [self::I, 'Halbklassen', 'verdoppelt die Lektionen der Lehrpersonen'],
            ]],
            'staffing_plans' => ['kind' => TableKind::Organization, 'table' => ['Stellenplan', 'Planung einer Schule für ein Schuljahr', 'Eingaben der VZE-Formel; alle Planungsdaten hängen daran'], 'columns' => [
                'school_id' => [self::I, 'Schule'],
                'school_year_id' => [self::I, 'Schuljahr'],
                'student_count' => [self::I, 'Schülerzahl', 'Stichtag 15. September'],
                'updated_student_count' => [self::I, 'Neue Schülerzahl', 'nach dem Stichtag; leer = unverändert'],
                'social_index' => [self::I, 'Sozialindex', 'Mittel der drei Vorjahre'],
                'gsl_first_year_count' => [self::I, 'DaZ 1. Jahr', 'Anzahl Schüler:innen'],
                'gsl_following_year_count' => [self::I, 'DaZ Folgejahre', 'Anzahl Schüler:innen'],
                'therapy_fte' => [self::I, 'Therapie', 'VZE'],
                'status' => [self::I, 'Stand', 'Meldung an den Kanton', PlanStatus::class],
                'is_budget_locked' => [self::I, 'Budget gesperrt', 'Sperre der Schulverwaltung'],
                'is_care_released' => [self::I, 'Betreuung freigegeben', 'Freigabe der Tagesstrukturen'],
            ]],
            'deadlines' => ['kind' => TableKind::Organization, 'table' => ['Frist', 'Termine im Jahresablauf der Planung', 'als Termine in EduKSX-Planner, sofern angebunden'], 'columns' => [
                'school_year_id' => [self::I, 'Schuljahr', 'Planung für dieses Schuljahr'],
                'due_on' => [self::I, 'Datum', 'Frist'],
                'title' => [self::I, 'Titel'],
                'responsible_role' => [self::I, 'Zuständig', 'Rolle, kein Name'],
                'law_reference' => [self::I, 'Rechtsgrundlage', 'z. B. LPVO § 9'],
                'is_done' => [self::I, 'Erledigt'],
            ]],
            'staff_members' => ['kind' => TableKind::Organization, 'table' => ['Person in der Planung', 'Angaben zur Person je Planung', 'Grundlage für Zuteilung, Pensum und Freigabe'], 'columns' => [
                'staffing_plan_id' => [self::I, 'Planung', 'Schule und Schuljahr'],
                'user_id' => [self::I, 'Person', 'Verweis auf die Person'],
                'staff_type' => [self::I, 'Art', '', StaffType::class],
                'employment_type' => [self::I, 'Anstellung', 'Anstellungsträger', EmploymentType::class],
                'birth_on' => [self::P, 'Geburtsdatum', 'nur für die Altersstufe der Jahresarbeitszeit'],
                'agreed_workload_percent' => [self::P, 'Vereinbarter Beschäftigungsgrad', 'Soll'],
                'previous_workload_percent' => [self::P, 'Pensum im Vorjahr', 'Vergleich'],
                'is_in_induction' => [self::P, 'Berufseinführung', 'Zuschlag je Lektion'],
                'is_new' => [self::P, 'Neuanstellung'],
                'is_career_changer' => [self::P, 'Quereinstieg'],
                'entry_on' => [self::P, 'Eintritt'],
                'exit_on' => [self::P, 'Austritt'],
                'remark' => [self::P, 'Bemerkung intern', 'nur Schulleitung und Schulverwaltung'],
                'workload_remark' => [self::P, 'Bemerkung auf der Pensenübersicht', 'sieht auch die Person'],
                'deleted_at' => [self::I, 'Gelöscht am', 'im Papierkorb'],
                'deleted_by_id' => [self::I, 'Gelöscht von', 'Konto'],
            ]],
            'staff_member_subjects' => ['kind' => TableKind::Organization, 'table' => ['Fach einer Person', 'Fächer, die eine Person unterrichten kann', 'Vorschläge bei der Zuteilung'], 'columns' => [
                'staff_member_id' => [self::I, 'Person', 'Verweis'],
                'subject_id' => [self::I, 'Fach', 'Verweis'],
            ]],
            'staffing_plan_coordinations' => ['kind' => TableKind::Organization, 'table' => ['Koordination Sekundarschule', 'Anteil je koordinierende Person', 'Teil des Stellenplans'], 'columns' => [
                'staffing_plan_id' => [self::I, 'Planung', 'Schule und Schuljahr'],
                'staff_member_id' => [self::I, 'Person', 'Verweis'],
                'fte' => [self::P, 'VZE', 'Anteil'],
            ]],
            'classes' => ['kind' => TableKind::Organization, 'table' => ['Klasse', 'Klassen der Planung ohne Namen von Schüler:innen', 'Klassenlektionen, VZE und Klassengrösse'], 'columns' => [
                'staffing_plan_id' => [self::I, 'Planung', 'Schule und Schuljahr'],
                'code' => [self::I, 'Klasse', 'z. B. 1A'],
                'grade' => [self::I, 'Jahrgang'],
                'track' => [self::I, 'Abteilung', 'A, B oder C'],
                'lesson_table_id' => [self::I, 'Lektionentafel'],
                'student_count' => [self::I, 'Schülerzahl'],
                'previous_code' => [self::I, 'Name im Vorjahr', 'Übernahme ins Folgejahr'],
                'remark' => [self::I, 'Bemerkung'],
                'deleted_at' => [self::I, 'Gelöscht am', 'im Papierkorb'],
                'deleted_by_id' => [self::I, 'Gelöscht von', 'Konto'],
            ]],
            'class_teachers' => ['kind' => TableKind::Organization, 'table' => ['Klassenlehrperson', 'Stundenanteil je Klasse', 'frei aufteilbar'], 'columns' => [
                'class_id' => [self::I, 'Klasse', 'Verweis'],
                'staff_member_id' => [self::I, 'Person', 'Verweis'],
                'hours' => [self::P, 'Stundenanteil', 'leer = gleichmässig'],
            ]],
            'resources' => ['kind' => TableKind::Organization, 'table' => ['Ressource', 'Budget je Ressourcentyp', 'Verbrauch und Saldo berechnet'], 'columns' => [
                'staffing_plan_id' => [self::I, 'Planung', 'Schule und Schuljahr'],
                'code' => [self::I, 'Schlüssel', 'verbindet berechnete Budgets mit der VZE-Formel'],
                'name' => [self::I, 'Ressource'],
                'unit' => [self::I, 'Einheit', '', Unit::class],
                'is_calculated' => [self::I, 'Berechnet', 'Budget aus der VZE-Formel'],
                'is_cantonal' => [self::I, 'Kantonal', 'Finanzierung'],
                'budget' => [self::I, 'Budget', 'Eingabe, wenn nicht berechnet'],
                'sort_order' => [self::I, 'Reihenfolge'],
            ]],
            'assignments' => ['kind' => TableKind::Organization, 'table' => ['Einsatz', 'Gefäss der Planung: Lektionen oder Anstellung', 'wird Personen zugeteilt'], 'columns' => [
                'staffing_plan_id' => [self::I, 'Planung', 'Schule und Schuljahr'],
                'assignment_group' => [self::I, 'Gruppe', '', AssignmentGroup::class],
                'category' => [self::I, 'Kategorie', 'z. B. Freifach, Assistenz'],
                'name' => [self::I, 'Bezeichnung', 'leer = Klasse und Fach'],
                'class_id' => [self::I, 'Klasse'],
                'subject_id' => [self::I, 'Fach'],
                'level' => [self::I, 'Stufe'],
                'unit' => [self::I, 'Einheit', 'WL, % oder WStd', Unit::class],
                'student_lessons' => [self::I, 'WL Schüler:innen', 'aus der Lektionentafel'],
                'teacher_amount' => [self::I, 'Soll Lehrpersonen', 'leer = aus den WL der Schüler:innen'],
                'is_half_class' => [self::I, 'Halbklassen', 'verdoppelt das Soll'],
                'is_first_semester' => [self::I, '1. Semester'],
                'is_second_semester' => [self::I, '2. Semester'],
                'hours_factor' => [self::I, 'Abweichender Faktor', 'Stunden je Jahreslektion'],
                'is_additional' => [self::I, 'Zusätzlich', 'ausserhalb der Lektionentafel'],
                'employment_type' => [self::I, 'Anstellungstyp', 'leer = nach Ressource', EmploymentType::class],
                'resource_id' => [self::I, 'Ressource', 'Finanzierung'],
                'remark' => [self::I, 'Bemerkung'],
                'deleted_at' => [self::I, 'Gelöscht am', 'im Papierkorb'],
                'deleted_by_id' => [self::I, 'Gelöscht von', 'Konto'],
            ]],
            'assignment_allocations' => ['kind' => TableKind::Organization, 'table' => ['Zuteilung', 'Anteil einer Person an einem Einsatz', 'ergibt das Pensum'], 'columns' => [
                'assignment_id' => [self::I, 'Einsatz', 'Verweis'],
                'staff_member_id' => [self::I, 'Person', 'Verweis'],
                'amount' => [self::P, 'Menge', 'in der Einheit des Einsatzes'],
            ]],
            'job_duties' => ['kind' => TableKind::Organization, 'table' => ['Gefäss des Berufsauftrags', 'Aufgaben, Ämter und Kustodien', 'Stunden je Person nach Regel'], 'columns' => [
                'staffing_plan_id' => [self::I, 'Planung', 'Schule und Schuljahr'],
                'name' => [self::I, 'Bezeichnung'],
                'code' => [self::I, 'Kürzel'],
                'area' => [self::I, 'Bereich', '', DutyArea::class],
                'funding_type' => [self::I, 'Art', 'aus Pauschale oder zusätzlich', DutyFunding::class],
                'rule_type' => [self::I, 'Regel', '', DutyRule::class],
                'hours' => [self::I, 'Stunden', 'fix je Person oder bei vollem Pensum'],
                'base_hours' => [self::I, 'Sockel', 'lineare Regel'],
                'base_up_to_lessons' => [self::I, 'Sockel bis', 'WL'],
                'full_from_lessons' => [self::I, 'Gesamte Zeit ab', 'WL'],
                'maximum_hours' => [self::I, 'Höchstens', 'Stunden'],
                'session_count' => [self::I, 'Anzahl im Jahr'],
                'attendance_hours' => [self::I, 'Präsenz je Mal', 'Stunden'],
                'preparation_hours' => [self::I, 'Vorbereitung je Mal', 'Stunden'],
                'is_relief' => [self::I, 'Entlastung', 'Stunden zählen negativ'],
                'is_office' => [self::I, 'Amt'],
                'is_custodianship' => [self::I, 'Kustodie'],
                'is_compensated' => [self::I, 'Zusätzlich entschädigt'],
                'target_hours' => [self::I, 'Stunden-Soll', 'Ämter und Kustodien'],
                'resource_id' => [self::I, 'Ressource', 'Finanzierung zusätzlicher Stunden'],
                'description' => [self::I, 'Beschreibung'],
                'remark' => [self::I, 'Bemerkung'],
                'deleted_at' => [self::I, 'Gelöscht am', 'im Papierkorb'],
                'deleted_by_id' => [self::I, 'Gelöscht von', 'Konto'],
            ]],
            'job_duty_participants' => ['kind' => TableKind::Organization, 'table' => ['Teilnahme am Gefäss', 'Personen mit allfälliger Abweichung', 'fliesst ins Pensum'], 'columns' => [
                'job_duty_id' => [self::I, 'Gefäss', 'Verweis'],
                'staff_member_id' => [self::I, 'Person', 'Verweis'],
                'hours_override' => [self::P, 'Abweichende Stunden', 'leer = nach Regel'],
            ]],
            'releases' => ['kind' => TableKind::Organization, 'table' => ['Freigabe', 'eingefrorener Stand des Pensums einer Person', 'Freigabe durch die Schulleitung, Anstellung durch die Schulverwaltung'], 'columns' => [
                'staff_member_id' => [self::I, 'Person', 'Verweis'],
                'status' => [self::I, 'Stand', '', ReleaseStatus::class],
                'snapshot' => [self::P, 'Stand bei der Freigabe', 'WL, Stunden, Pensum und Posten'],
                'released_at' => [self::I, 'Freigegeben am'],
                'released_by_id' => [self::I, 'Freigegeben von', 'Konto'],
                'employed_at' => [self::I, 'Angestellt am'],
                'employed_by_id' => [self::I, 'Angestellt von', 'Konto'],
                'changed_at' => [self::I, 'Änderung erkannt am', 'Planung weicht vom Stand ab'],
                'changed_fingerprint' => [self::I, 'Prüfsumme der Änderung', 'zuletzt gemeldeter Stand'],
                'acknowledged_at' => [self::I, 'Änderung quittiert am', 'Schulverwaltung'],
                'remark' => [self::P, 'Bemerkung der Schulleitung'],
                'administration_note' => [self::P, 'Rückmeldung der Schulverwaltung'],
            ]],
            'care_offerings' => ['kind' => TableKind::Organization, 'table' => ['Angebot der Tagesstrukturen', 'Betreuung an einem Wochentag', 'Bedarf an Betreuungspersonen'], 'columns' => [
                'staffing_plan_id' => [self::I, 'Planung', 'Schule und Schuljahr'],
                'name' => [self::I, 'Angebot'],
                'weekday' => [self::I, 'Wochentag', '1 = Montag'],
                'starts_at_time' => [self::I, 'Von', 'Uhrzeit'],
                'ends_at_time' => [self::I, 'Bis', 'Uhrzeit'],
                'child_count' => [self::I, 'Kinder', 'angemeldet, nur die Anzahl'],
            ]],
            'workload_surveys' => ['kind' => TableKind::Organization, 'table' => ['Pensenumfrage', 'Wünsche einer Person für das Schuljahr', 'ausgefüllt von der Person'], 'columns' => [
                'staff_member_id' => [self::I, 'Person', 'Verweis'],
                'status' => [self::I, 'Stand', '', SurveyStatus::class],
                'continuation' => [self::P, 'Weiterbeschäftigung', '', Continuation::class],
                'desired_workload_percent' => [self::P, 'Wunschpensum', '%'],
                'desired_lessons' => [self::P, 'Wunschpensum', 'WL'],
                'levels' => [self::P, 'Stufen'],
                'subjects_wish' => [self::P, 'Fächer'],
                'class_teacher_wish' => [self::P, 'Klassenlehrperson', '', ClassTeacherWish::class],
                'wishes' => [self::P, 'Wünsche'],
                'blocked_times' => [self::P, 'Sperrzeiten'],
                'free_days' => [self::P, 'Freie Zeiten'],
                'remark' => [self::P, 'Bemerkung'],
                'invited_at' => [self::I, 'Eingeladen am'],
                'reminded_at' => [self::I, 'Erinnert am'],
                'submitted_at' => [self::I, 'Eingereicht am'],
            ]],
            'survey_questions' => ['kind' => TableKind::Organization, 'table' => ['Eigene Frage', 'Frage der Schule in der Pensenumfrage', 'keine Fragen zu Gesundheit, Familie, Religion oder Politik'], 'columns' => [
                'staffing_plan_id' => [self::I, 'Planung', 'Schule und Schuljahr'],
                'question' => [self::I, 'Frage', 'keine Fragen zu Gesundheit, Familie, Religion oder Politik'],
                'sort_order' => [self::I, 'Reihenfolge'],
                'is_active' => [self::I, 'Aktiv', 'erscheint in der Umfrage'],
            ]],
            'workload_survey_answers' => ['kind' => TableKind::Organization, 'table' => ['Antwort', 'Antwort auf eine eigene Frage der Schule', 'ausgefüllt von der Person'], 'columns' => [
                'workload_survey_id' => [self::I, 'Umfrage', 'Verweis'],
                'survey_question_id' => [self::I, 'Frage', 'Verweis'],
                'answer' => [self::P, 'Antwort'],
            ]],
            'absences' => ['kind' => TableKind::Organization, 'table' => ['Ausfall', 'Abwesenheit mit Stellvertretung', 'Grund nur als Kategorie'], 'columns' => [
                'staff_member_id' => [self::P, 'Person', 'abwesend'],
                'reason' => [self::S, 'Grund', 'nur Kategorie, keine Diagnose', AbsenceReason::class],
                'valid_from' => [self::P, 'Von', 'erster Tag'],
                'valid_until' => [self::P, 'Bis', 'letzter Tag'],
                'weekly_lessons' => [self::I, 'Wochenlektionen', 'zu vertreten'],
                'substitute_id' => [self::P, 'Stellvertretung', 'Verweis auf die Person'],
                'funding' => [self::I, 'Finanzierung', '', Funding::class],
                'status' => [self::I, 'Stand', '', AbsenceStatus::class],
                'deleted_at' => [self::I, 'Gelöscht am', 'im Papierkorb'],
                'deleted_by_id' => [self::I, 'Gelöscht von', 'Konto'],
            ]],
            'absence_reports' => ['kind' => TableKind::Organization, 'table' => ['Rapport', 'gehaltene Lektionen je Tag', 'Abrechnung und Meldung'], 'columns' => [
                'absence_id' => [self::I, 'Ausfall', 'Verweis'],
                'held_on' => [self::P, 'Datum'],
                'lessons' => [self::I, 'Lektionen'],
            ]],
            'mid_year_changes' => ['kind' => TableKind::Organization, 'table' => ['Mutation im Schuljahr', 'z. B. Teamteaching oder Teilung', 'Begründung und Finanzierung'], 'columns' => [
                'staffing_plan_id' => [self::I, 'Planung', 'Schule und Schuljahr'],
                'class_id' => [self::I, 'Klasse'],
                'change_type' => [self::I, 'Was'],
                'reason' => [self::P, 'Warum', 'sachlich, ohne Angaben zur Gesundheit'],
                'weekly_lessons' => [self::I, 'Lektionen', 'zusätzlich'],
                'funding' => [self::I, 'Finanzierung', '', Funding::class],
                'staff_member_id' => [self::I, 'Person', 'übernimmt'],
                'starts_on' => [self::I, 'Start', 'Montag'],
                'status' => [self::I, 'Stand', '', ChangeStatus::class],
                'deleted_at' => [self::I, 'Gelöscht am', 'im Papierkorb'],
                'deleted_by_id' => [self::I, 'Gelöscht von', 'Konto'],
            ]],
            'staff_reviews' => ['kind' => TableKind::Organization, 'table' => ['Personalgespräch', 'Beurteilung, Probezeitgespräch, Unterrichtsbesuch', 'nur Schulleitung; Einsicht wird protokolliert'], 'columns' => [
                'user_id' => [self::P, 'Person', 'Mitarbeiter:in'],
                'school_id' => [self::I, 'Schule', 'nur ihre Schulleitung sieht es'],
                'review_type' => [self::P, 'Art', '', ReviewType::class],
                'held_on' => [self::P, 'Datum'],
                'status' => [self::P, 'Stand', '', ReviewStatus::class],
                'preparation' => [self::S, 'Vorbereitung', 'Formular vor dem Gespräch'],
                'result' => [self::S, 'Ergebnis', 'Dokumentation'],
                'is_shared' => [self::I, 'Für die Person freigegeben'],
                'is_shared_with_administration' => [self::I, 'Für die Schulverwaltung freigegeben'],
                'lead_user_id' => [self::I, 'Leitung', 'Schulleitung'],
                'deleted_at' => [self::I, 'Gelöscht am', 'im Papierkorb'],
                'deleted_by_id' => [self::I, 'Gelöscht von', 'Konto'],
            ]],
            'dossier_categories' => ['kind' => TableKind::Organization, 'table' => ['Kategorie des Personaldossiers', 'Gliederung und Aufbewahrung', 'Einstellungen der Schule'], 'columns' => [
                'name' => [self::I, 'Kategorie'],
                'sort_order' => [self::I, 'Reihenfolge'],
                'is_employment' => [self::I, 'Betrifft die Anstellung', 'die Schulverwaltung sieht nur solche Einträge'],
                'retention_years' => [self::I, 'Aufbewahrung in Jahren', 'ab Datum des Eintrags'],
            ]],
            'dossier_templates' => ['kind' => TableKind::Organization, 'table' => ['Vorlage für einen Eintrag', 'Titel und Kategorie', 'Erfassung im Personaldossier'], 'columns' => [
                'dossier_category_id' => [self::I, 'Kategorie', 'Verweis'],
                'title' => [self::I, 'Titel'],
            ]],
            'dossier_entries' => ['kind' => TableKind::Organization, 'table' => ['Eintrag im Personaldossier', 'Angaben zu einem Dokument', 'die Datei liegt in der Ablage, hier nur der Verweis'], 'columns' => [
                'user_id' => [self::P, 'Person', 'Mitarbeiter:in'],
                'school_id' => [self::I, 'Schule', 'nur ihre Schulleitung sieht es'],
                'dossier_category_id' => [self::I, 'Kategorie'],
                'title' => [self::S, 'Titel'],
                'entry_on' => [self::P, 'Datum', 'des Dokuments'],
                'note' => [self::S, 'Notiz'],
                'document_uri' => [self::P, 'Dokument', 'Verweis in die Ablage'],
                'is_shared' => [self::I, 'Für die Person freigegeben'],
                'is_shared_with_administration' => [self::I, 'Für die Schulverwaltung freigegeben'],
                'staff_review_id' => [self::I, 'Gespräch', 'Verweis'],
                'deleted_at' => [self::I, 'Gelöscht am', 'im Papierkorb'],
                'deleted_by_id' => [self::I, 'Gelöscht von', 'Konto'],
            ]],
            'planning_events' => ['kind' => TableKind::Log, 'table' => ['Verlauf der Planung', 'Freigaben, Anstellungen, Sperren und Umfrage', 'Anzeige in «Freigaben»; unveränderlich'], 'columns' => [
                'event_id' => [self::I, 'Ereignis-ID', 'eindeutig'],
                'staffing_plan_id' => [self::I, 'Planung', 'Schule und Schuljahr'],
                'staff_member_id' => [self::I, 'Person', 'betroffene Person'],
                'actor_id' => [self::I, 'Ausgelöst von', 'Konto'],
                'event_type' => [self::I, 'Art', 'Schlüssel des Vorgangs'],
                'text' => [self::I, 'Eintrag', 'lesbar, ohne Namen'],
                'occurred_at' => [self::I, 'Zeitpunkt'],
            ]],
            'outbox_events' => ['kind' => TableKind::Helper, 'table' => ['Ausgehendes Ereignis', 'Warteschlange für EduKSX-Connect', 'nur Kennungen, keine Personendaten'], 'columns' => [
                'type' => [self::I, 'Ereignisart'],
                'payload' => [self::I, 'Inhalt', 'nur Kennungen'],
                'occurred_at' => [self::I, 'Eingetreten am'],
                'delivered_at' => [self::I, 'Zugestellt am'],
                'event_id' => [self::I, 'Ereignis-ID', 'eindeutig'],
            ]],
        ];
    }

    /** @return array<string, TableKind> */
    public static function kinds(): array
    {
        return array_map(fn (array $table): TableKind => $table['kind'], self::all());
    }

    /** @return array<string, array<string, DataClass>> */
    public static function classes(): array
    {
        return array_map(fn (array $table): array => array_fill_keys(self::STANDARD, self::I) + array_map(fn (array $column): DataClass => $column[0], $table['columns']), self::all());
    }

    /** @return array<string, array{table: array{0: string, 1: string, 2: string}, columns: array<string, list<mixed>>}> */
    public static function descriptions(): array
    {
        return array_map(fn (array $table): array => [
            'table' => $table['table'],
            'columns' => array_map(fn (array $column): array => [$column[1], $column[2] ?? '', $column[3] ?? null], $table['columns']),
        ], self::all());
    }

    /**
     * Zwecke der Bearbeitung (KONZEPT-DATENSCHUTZ-ZH; docs/DATENSCHUTZ.md §2).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function purposes(): array
    {
        $law = 'Lehrpersonalgesetz (LPG) und Lehrpersonalverordnung (LPVO) des Kantons Zürich; ZU PRÜFEN durch die Schule';
        $years = config('staffing.retention.plan_years').' Jahre nach Ende des Schuljahrs (ZU PRÜFEN)';

        return [
            'planning' => ['purpose' => 'Stellen, Klassen und Einsätze planen, Pensum und Berufsauftrag berechnen', 'basis' => $law, 'scope' => 'Mitarbeitende der Schulen; Klassen ohne Namen', 'subjects' => 'Mitarbeitende', 'recipients' => 'Schulleitung der Schule, Schulverwaltung, eigene Person', 'retention' => $years, 'tables' => ['schools', 'school_years', 'planning_parameters', 'planning_parameter_age_bands', 'subjects', 'lesson_tables', 'lesson_table_subjects', 'staffing_plans', 'staffing_plan_coordinations', 'deadlines', 'staff_members', 'staff_member_subjects', 'classes', 'class_teachers', 'resources', 'assignments', 'assignment_allocations', 'job_duties', 'job_duty_participants', 'mid_year_changes', 'care_offerings'], 'operations' => ['erfassen', 'berechnen', 'exportieren', 'löschen']],
            'release' => ['purpose' => 'Pensen freigeben und anstellen', 'basis' => $law, 'scope' => 'Mitarbeitende mit freigegebenem Pensum', 'subjects' => 'Mitarbeitende', 'recipients' => 'Schulleitung, Schulverwaltung', 'retention' => $years, 'tables' => ['releases', 'planning_events'], 'operations' => ['freigeben', 'vergleichen', 'anstellen', 'löschen']],
            'survey' => ['purpose' => 'Wünsche zum Pensum erheben', 'basis' => $law, 'scope' => 'eingeladene Mitarbeitende', 'subjects' => 'Mitarbeitende', 'recipients' => 'eigene Person, Schulleitung', 'retention' => config('staffing.retention.survey_years').' Jahre nach Ende des Schuljahrs (ZU PRÜFEN)', 'tables' => ['workload_surveys', 'workload_survey_answers', 'survey_questions'], 'operations' => ['befragen', 'übernehmen', 'löschen']],
            'substitution' => ['purpose' => 'Ausfälle vertreten und dem Kanton melden', 'basis' => $law, 'scope' => 'Ausfälle mit Kategorie, nie eine Diagnose', 'subjects' => 'Mitarbeitende', 'recipients' => 'Schulleitung, Schulverwaltung', 'retention' => config('staffing.retention.absence_years').' Jahre nach Ende des Ausfalls (ZU PRÜFEN)', 'tables' => ['absences', 'absence_reports'], 'operations' => ['erfassen', 'melden', 'löschen']],
            'dossier' => ['purpose' => 'Personalführung: Gespräche und Personaldossier', 'basis' => $law, 'scope' => 'Angaben zu Dokumenten und Gesprächen', 'subjects' => 'Mitarbeitende', 'recipients' => 'Schulleitung der Schule; Schulverwaltung nur Anstellung und Freigegebenes; eigene Person nur Freigegebenes', 'retention' => 'je Kategorie, sonst '.config('staffing.retention.dossier_years').' Jahre (ZU PRÜFEN)', 'tables' => ['staff_reviews', 'dossier_categories', 'dossier_templates', 'dossier_entries'], 'operations' => ['erfassen', 'einsehen mit Protokoll', 'freigeben', 'löschen']],
            'access' => ['purpose' => 'Anmelden und Rechte', 'basis' => 'Informationssicherheit nach IDG', 'scope' => 'alle Konten', 'subjects' => 'Mitarbeitende', 'recipients' => 'Administration', 'retention' => config('staffing.retention.trash_days').' Tage nach der Sperre, sobald Planung und Dossier gelöscht sind', 'tables' => ['organizations', 'users', 'school_assignments', 'auth_passkeys'], 'operations' => ['anmelden', 'berechtigen', 'sperren']],
            'events' => ['purpose' => 'Ereignisse an EduKSX-Connect melden', 'basis' => 'Plattformvertrag; ohne Personendaten', 'scope' => 'Freigaben und Anstellungen, nur Kennungen', 'subjects' => 'keine direkt bestimmbaren', 'recipients' => 'EduKSX-Connect', 'retention' => config('staffing.retention.outbox_days').' Tage', 'tables' => ['outbox_events'], 'operations' => ['melden', 'löschen']],
        ];
    }
}
