<?php

namespace App\Demo;

use App\Enums\Role;
use App\Models\Absence;
use App\Models\Assignment;
use App\Models\CareOffering;
use App\Models\DossierCategory;
use App\Models\DossierEntry;
use App\Models\JobDuty;
use App\Models\LessonTable;
use App\Models\MidYearChange;
use App\Models\PlanResource;
use App\Models\School;
use App\Models\SchoolAssignment;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\StaffingPlan;
use App\Models\StaffMember;
use App\Models\StaffReview;
use App\Models\Subject;
use App\Models\User;
use App\Models\WorkloadSurvey;
use App\Planning\Defaults;
use App\Services\ClassLessons;
use App\Services\Releases;
use App\Support\Organization;
use EduKSX\Core\Auth\RecoveryCodes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Erfundene Sekundarschule Musterhausen mit der Planung 2027/28 aus dem Prototyp (database/demo/planung.json). Keine
 * echten Personen, Adressen nur `.example`.
 */
final class DemoData
{
    public const PASSWORD = 'Muster-Einsatzplan-2027';

    /** Öffentlich bekannter Testschlüssel, nur für die Demo. */
    public const SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    private const STAFF_TYPES = ['Lehrperson' => 'teacher', 'Schulische Heilpädagogik' => 'special_needs_teacher', 'Lehrperson DaZ' => 'gsl_teacher', 'Klassenassistenz' => 'assistant', 'Schulleitung' => 'principal', 'Stellvertretungspool' => 'substitute', 'Betreuung' => 'carer'];

    private const GROUPS = ['klasse' => 'class_lesson', 'weitere' => 'other_lesson', 'sp' => 'special_needs', 'anstellung' => 'position'];

    private const UNITS = ['WL' => 'weekly_lessons', '%' => 'percent', 'WStd' => 'weekly_hours'];

    private const RESOURCES = ['ba' => 'teaching', 'pool' => 'pool', 'kommunal' => 'municipal_lessons', 'daz' => 'gsl', 'assistenz' => 'assistance', 'sl' => 'principal', 'betreuung' => 'care', 'kommAnst' => 'municipal_staff'];

    private const AREAS = ['Schule' => 'school', 'Zusammenarbeit' => 'collaboration', 'Weiterbildung' => 'training', 'Flex' => 'flex'];

    private const YES_NO = ['ja' => 'yes', 'nein' => 'no'];

    private const FUNDING = ['Kurzvikariat (ausserhalb Berufsauftrag)' => 'short_term', 'Gestaltungspool' => 'design_pool'];

    /** @var array<string, string> Kennung im Prototyp → staff_members.id */
    private array $people = [];

    /** @var array<string, string> Kennung im Prototyp → users.id */
    private array $users = [];

    private StaffingPlan $plan;

    /** @param  array<string, mixed>  $data */
    private function __construct(private readonly array $data) {}

    public static function load(): void
    {
        /** @var array<string, mixed> $data */
        $data = json_decode(File::get(database_path('demo/planung.json')), true, flags: JSON_THROW_ON_ERROR);
        DB::transaction(fn () => (new self($data))->run());
    }

    /** Freigaben in jedem Stand: freigegeben, angestellt und seither geändert (nur Demo, nicht in den Tests). */
    public static function releases(): void
    {
        $plan = StaffingPlan::query()->firstOrFail();
        $user = fn (string $name): User => User::query()->where('name', $name)->firstOrFail();
        $members = StaffMember::query()->where('staffing_plan_id', $plan->id)
            ->whereIn('user_id', array_map(fn (string $name): string => $user($name)->id, ['Elena Modell', 'Nina Schema', 'Sara Testmann']))->pluck('id', 'user_id');
        Auth::setUser($user('Petra Leitwerk'));
        $releases = Releases::release($plan, array_values($members->all()))->keyBy('staff_member_id');
        Auth::setUser($user('Sven Verwaltung'));
        foreach (['Nina Schema', 'Sara Testmann'] as $name) {
            Releases::employ($releases->get($members[$user($name)->id]) ?? throw new \LogicException($name), null);
        }
        // Nach der Anstellung übernimmt Sara noch die offene Musiklektion der 2B
        Auth::setUser($user('Petra Leitwerk'));
        Assignment::query()->where('staffing_plan_id', $plan->id)->where('class_id', SchoolClass::query()->where('staffing_plan_id', $plan->id)->where('code', '2B')->valueOrFail('id'))
            ->where('subject_id', Subject::query()->where('code', 'Mu')->valueOrFail('id'))->firstOrFail()
            ->allocations()->create(['staff_member_id' => $members[$user('Sara Testmann')->id], 'amount' => 1]);
        Releases::detectChanges($plan);
        Auth::forgetUser();
    }

    private function run(): void
    {
        $year = SchoolYear::query()->firstOrCreate(['name' => '2027/28'], ['starts_on' => '2027-08-01', 'ends_on' => '2028-07-31']);
        Defaults::schoolYear($year);
        SchoolYear::query()->firstOrCreate(['name' => '2028/29'], ['starts_on' => '2028-08-01', 'ends_on' => '2029-07-31']);
        $school = School::query()->create(['name' => 'Sekundarschule Musterhausen', 'short_name' => 'Sek', 'school_level' => 'secondary']);
        School::query()->create(['name' => 'Primarschule Musterhausen', 'short_name' => 'Primar', 'school_level' => 'primary']);
        $x = $this->data['stellen'];
        $this->plan = StaffingPlan::query()->create(['school_id' => $school->id, 'school_year_id' => $year->id, 'student_count' => $x['schuelerzahl'], 'social_index' => $x['sozialindex'], 'gsl_first_year_count' => $x['dazErstesJahr'], 'gsl_following_year_count' => $x['dazFolgejahre'], 'therapy_fte' => $x['therapieVZE'], 'status' => 'planning']);
        Defaults::resources($this->plan);
        foreach ($this->data['ressourcen'] as $resource) {
            PlanResource::query()->where('staffing_plan_id', $this->plan->id)->where('code', self::RESOURCES[$resource['id']])->firstOrFail()->update(['name' => $resource['name'], 'budget' => $resource['budget'] ?? null]);
        }
        $this->people($school);
        foreach ($x['koordination'] as $entry) {
            $this->plan->coordinations()->create(['staff_member_id' => $this->people[$entry['person']], 'fte' => $entry['vze']]);
        }
        $this->assignments($this->classes());
        $this->duties();
        $this->processes();
    }

    private function people(School $school): void
    {
        $roles = ['p15' => Role::Principal, 'p13' => Role::CareLead];
        $subjects = Subject::query()->pluck('id', 'code');
        foreach ($this->data['personen'] as $x) {
            $role = $roles[$x['id']] ?? Role::Reader;
            $user = self::user($x['name'], $role, $x['kuerzel']);
            if ($role->needsSchool()) {
                SchoolAssignment::query()->create(['user_id' => $user->id, 'school_id' => $school->id]);
            }
            $member = StaffMember::query()->create([
                'staffing_plan_id' => $this->plan->id, 'user_id' => $user->id, 'staff_type' => self::STAFF_TYPES[$x['art']],
                'employment_type' => in_array($x['art'], ['Klassenassistenz', 'Betreuung'], true) ? 'municipal' : 'cantonal', 'birth_on' => $x['geburtsdatum'], 'agreed_workload_percent' => $x['bgSoll'] ?? null, 'previous_workload_percent' => $x['pensumVorjahr'] ?? null,
                'is_in_induction' => $x['berufseinfuehrung'] ?? false, 'is_new' => $x['neu'] ?? false, 'is_career_changer' => $x['quest'] ?? false, 'remark' => $x['bemerkung'] ?? null, 'workload_remark' => $x['bemerkungPensen'] ?? null,
            ]);
            foreach ($x['faecher'] as $code) {
                $member->subjects()->create(['subject_id' => $subjects[$code]]);
            }
            $this->people[$x['id']] = $member->id;
            $this->users[$x['id']] = $user->id;
        }
        self::user('Sven Verwaltung', Role::SchoolOffice);
        self::user('Ada Admin', Role::Admin);
    }

    /** @return array<string, string> Klasse → Kennung */
    private function classes(): array
    {
        $tables = LessonTable::query()->where('school_year_id', $this->plan->school_year_id)->pluck('id', 'code');
        $ids = [];
        foreach ($this->data['klassen'] as $x) {
            $class = SchoolClass::query()->create(['staffing_plan_id' => $this->plan->id, 'code' => $x['id'], 'grade' => $x['jahrgang'], 'track' => $x['abteilung'], 'lesson_table_id' => $tables[(string) $x['tafel']], 'student_count' => $x['schueler'], 'previous_code' => $x['nameVorjahr'] ?: null, 'remark' => $x['bemerkung'] ?: null]);
            foreach ($x['klp'] as $person) {
                $class->teachers()->create(['staff_member_id' => $this->people[$person], 'hours' => $x['klpStunden'][$person] ?? null]);
            }
            ClassLessons::create($class);
            $ids[$x['id']] = $class->id;
        }

        return $ids;
    }

    /** @param  array<string, string>  $classes */
    private function assignments(array $classes): void
    {
        $subjects = Subject::query()->pluck('id', 'code');
        $resources = PlanResource::query()->where('staffing_plan_id', $this->plan->id)->pluck('id', 'code');
        foreach ($this->data['lektionen'] as $x) {
            $isAdditional = $x['zusatz'] ?? false;
            $classId = $classes[$x['klasse']] ?? null;
            $subjectId = $subjects[$x['fach'] ?? ''] ?? null;
            $values = [
                'category' => $x['kategorie'] ?? null, 'level' => $x['stufe'] ?? null, 'student_lessons' => $x['wlSus'] ?? null, 'teacher_amount' => $x['wlLp'] ?? null, 'is_half_class' => $x['halbklassen'],
                'is_first_semester' => $x['semester'][0], 'is_second_semester' => $x['semester'][1], 'hours_factor' => $x['faktor'], 'resource_id' => $resources[self::RESOURCES[$x['ressource']]], 'remark' => $x['bemerkung'] ?: null,
            ];
            $assignment = $classId !== null && ! $isAdditional ? Assignment::query()->where('class_id', $classId)->where('subject_id', $subjectId)->where('is_additional', false)->first() : null;
            if ($assignment !== null) {
                $assignment->update($values);
            } else {
                $assignment = Assignment::query()->create([...$values, 'staffing_plan_id' => $this->plan->id, 'assignment_group' => self::GROUPS[$x['gruppe']], 'name' => $x['name'] ?? null, 'class_id' => $classId, 'subject_id' => $subjectId, 'unit' => self::UNITS[$x['einheit'] ?? 'WL'], 'is_additional' => $isAdditional]);
            }
            foreach ($x['zuteilung'] as $entry) {
                $assignment->allocations()->create(['staff_member_id' => $this->people[$entry['person']], 'amount' => $entry['wl']]);
            }
        }
    }

    private function duties(): void
    {
        $resources = PlanResource::query()->where('staffing_plan_id', $this->plan->id)->pluck('id', 'code');
        foreach ($this->data['gefaesse'] as $x) {
            $duty = JobDuty::query()->create([
                'staffing_plan_id' => $this->plan->id, 'name' => $x['name'], 'code' => $x['kurz'], 'area' => self::AREAS[$x['bereich']], 'funding_type' => $x['art'] === 'zusatz' ? 'additional' : 'allowance', 'rule_type' => $x['regel'] === 'linear' ? 'linear' : 'fixed',
                'hours' => $x['stunden'] ?? null, 'base_hours' => $x['sockel'] ?? null, 'base_up_to_lessons' => $x['sockelBis'] ?? null, 'full_from_lessons' => $x['gesamtAb'] ?? null, 'maximum_hours' => $x['max'] ?? null, 'session_count' => $x['anzahl'] ?? null, 'attendance_hours' => $x['praesenz'] ?? null, 'preparation_hours' => $x['vorbereitung'] ?? null,
                'is_relief' => ($x['vorzeichen'] ?? '') === '-', 'is_office' => $x['amt'] ?? false, 'is_custodianship' => $x['kustodie'] ?? false, 'is_compensated' => $x['entschaedigt'] ?? false, 'target_hours' => $x['soll'] ?? null, 'resource_id' => ($x['ressource'] ?? '') !== '' ? $resources[self::RESOURCES[$x['ressource']]] : null,
                'description' => $x['beschreibung'] ?? null, 'remark' => $x['bemerkung'] ?? null,
            ]);
            foreach ($x['teilnehmende'] as $person) {
                $duty->participants()->create(['staff_member_id' => $this->people[$person]]);
            }
        }
    }

    private function processes(): void
    {
        $surveyStatus = ['eingereicht' => 'submitted', 'in Bearbeitung' => 'in_progress', 'eingeladen' => 'invited'];
        foreach ($this->data['umfrage'] as $person => $x) {
            WorkloadSurvey::query()->create(['staff_member_id' => $this->people[$person], 'status' => $surveyStatus[$x['status']], 'continuation' => self::YES_NO[$x['weiter'] ?? ''] ?? null, 'desired_workload_percent' => $x['wunschProzent'] ?? null, 'desired_lessons' => $x['wunschWL'] ?? null, 'levels' => ($x['stufen'] ?? '') ?: null, 'subjects_wish' => ($x['faecher'] ?? '') ?: null, 'class_teacher_wish' => self::YES_NO[$x['klp'] ?? ''] ?? null, 'wishes' => ($x['wuensche'] ?? '') ?: null, 'blocked_times' => ($x['sperr'] ?? '') ?: null, 'free_days' => ($x['frei'] ?? '') ?: null, 'remark' => ($x['bemerkung'] ?? '') ?: null, 'invited_at' => now(), 'submitted_at' => $x['status'] === 'eingereicht' ? now() : null]);
        }
        $reasons = ['Krankheit' => 'illness', 'Weiterbildung' => 'training', 'Unfall' => 'accident'];
        $status = ['geplant' => 'planned', 'erfasst' => 'recorded', 'an Kanton gemeldet' => 'reported'];
        foreach ($this->data['ausfaelle'] as $x) {
            $absence = Absence::query()->create(['staff_member_id' => $this->people[$x['person']], 'reason' => $reasons[$x['grund']], 'valid_from' => $x['von'], 'valid_until' => $x['bis'], 'weekly_lessons' => $x['wl'], 'substitute_id' => $this->people[$x['vertretung']] ?? null, 'funding' => self::FUNDING[$x['quelle']], 'status' => $status[$x['status']]]);
            foreach ($x['rapport'] as $entry) {
                $absence->reports()->create(['held_on' => $entry['datum'], 'lessons' => $entry['lektionen']]);
            }
        }
        foreach ($this->data['mutationen'] as $x) {
            MidYearChange::query()->create(['staffing_plan_id' => $this->plan->id, 'class_id' => SchoolClass::query()->where('staffing_plan_id', $this->plan->id)->where('code', $x['klasse'])->value('id'), 'change_type' => $x['was'], 'reason' => $x['warum'], 'weekly_lessons' => $x['lektionen'], 'funding' => self::FUNDING[$x['quelle']], 'staff_member_id' => $this->people[$x['person']], 'starts_on' => $x['start'], 'status' => 'recorded']);
        }
        $weekdays = ['Mo' => 1, 'Di' => 2, 'Mi' => 3, 'Do' => 4, 'Fr' => 5];
        foreach ($this->data['angebote'] as $x) {
            CareOffering::query()->create(['staffing_plan_id' => $this->plan->id, 'name' => $x['name'], 'weekday' => $weekdays[$x['tag']], 'starts_at_time' => $x['von'], 'ends_at_time' => $x['bis'], 'child_count' => $x['kinder']]);
        }
        $types = ['Probezeitgespräch' => 'probation_interim', 'Mitarbeitendenbeurteilung' => 'appraisal', 'Unterrichtsbesuch' => 'classroom_visit', 'Mitarbeitendengespräch (Arbeitszeit)' => 'annual_talk'];
        $states = ['geplant' => 'planned', 'Formular vorbereitet' => 'form_prepared', 'dokumentiert' => 'documented'];
        foreach ($this->data['gespraeche'] as $x) {
            StaffReview::query()->create(['user_id' => $this->users[$x['person']], 'school_id' => $this->plan->school_id, 'review_type' => $types[$x['art']], 'held_on' => $x['datum'], 'status' => $states[$x['status']], 'result' => $x['freigegeben'] ? 'Beispieltext: Lernziele klar, gute Struktur.' : null, 'is_shared' => $x['freigegeben'], 'lead_user_id' => $this->users['p15']]);
        }
        $categories = DossierCategory::query()->orderBy('sort_order')->pluck('id')->all();
        foreach ($this->data['dossier'] as $person => $entries) {
            foreach ($entries as $x) {
                DossierEntry::query()->create(['user_id' => $this->users[$person], 'school_id' => $this->plan->school_id, 'dossier_category_id' => $categories[$x['kategorie']], 'title' => $x['titel'], 'entry_on' => $x['datum'], 'note' => $x['notiz'] ?: null]);
            }
        }
    }

    private static function user(string $name, Role $role, ?string $shortName = null): User
    {
        $needsFactor = $role !== Role::Reader;

        return User::query()->create([
            'organization_id' => Organization::instanceId(), 'name' => $name, 'short_name' => $shortName, 'email' => str_replace(' ', '.', strtolower($name)).'@schule.example', 'password' => self::PASSWORD, 'role' => $role,
            'two_factor_secret' => $needsFactor ? self::SECRET : null, 'two_factor_confirmed_at' => $needsFactor ? now() : null, 'two_factor_recovery_codes' => $needsFactor ? RecoveryCodes::generate()['hashes'] : null,
        ]);
    }
}
