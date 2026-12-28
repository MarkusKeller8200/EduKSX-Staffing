<?php

namespace App\Api;

use App\Data\StaffingTables;
use App\Enums\Role;
use App\Services\Surveys;
use Illuminate\Support\Str;

/**
 * OpenAPI-Beschreibung aus App\Api\Definitions und den Fachaktionen. Die Datei openapi/staffing-v1.json schreibt
 * `php artisan staffing:openapi`; ein Test prüft, dass sie zum Code passt.
 */
final class OpenApi
{
    private const ID = '0198f2a4-7c1e-7b3a-9d52-3f6a1b2c4d5e';

    private const TAGS = [
        'Planung' => 'Klassen, Einsätze, Personen, Berufsauftrag und Ressourcen einer Schule für ein Schuljahr',
        'Berechnung' => 'Stellenplan, Pensen, Prüfregeln und Übersichten; gerechnet wird immer auf dem Server',
        'Freigaben' => 'Pensen freigeben (Schulleitung) und anstellen (Schulverwaltung)',
        'Abläufe' => 'Pensenumfrage, Stellvertretungen und Mutationen',
        'Personaldossier' => 'Gespräche und Dossier; jede Einsicht wird protokolliert',
        'Tagesstrukturen' => 'Angebote und Bedarf an Betreuung',
        'Grundlagen' => 'Schulen, Schuljahre, kantonale Vorgaben und Lektionentafeln',
        'Eigene Daten' => 'Nur Angaben über die angemeldete Person',
        'Administration' => 'Konten und Angaben der Instanz',
    ];

    private const RESOURCE_TAGS = [
        'staffing-plans' => 'Planung', 'staff-members' => 'Planung', 'classes' => 'Planung', 'resources' => 'Planung', 'assignments' => 'Planung', 'job-duties' => 'Planung', 'releases' => 'Freigaben', 'workload-surveys' => 'Abläufe', 'survey-questions' => 'Abläufe', 'absences' => 'Abläufe', 'mid-year-changes' => 'Abläufe',
        'staff-reviews' => 'Personaldossier', 'dossier-entries' => 'Personaldossier', 'dossier-categories' => 'Personaldossier', 'care-offerings' => 'Tagesstrukturen',
    ];

    /** @var array<string, array<string, mixed>> */
    private array $paths = [];

    /** @var array<string, mixed> */
    private array $schemas = [];

    /** @return array<string, mixed> */
    public static function build(): array
    {
        $self = new self;
        $self->common();
        $self->own();
        $self->actions();
        $self->administration();
        foreach (Definitions::all() as $slug => $definition) {
            $self->resource($slug, $definition);
        }
        ksort($self->schemas);

        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'EduKSX-Staffing', 'x-eduksx-module' => 'staffing', 'x-eduksx-api-standard' => '1.4', 'version' => '1.0.0', 'summary' => 'Stellen- und Pensenplanung für Schulen',
                'description' => implode("\n\n", [
                    'Schnittstelle von EduKSX-Staffing.',
                    '**Anmeldung:** Die Oberfläche nutzt das Cookie der Sitzung. Zugriff mit Token für andere Module folgt mit EduKSX-Ident.',
                    '**Ändernde Anfragen** brauchen die Kopfzeile `X-EduKSX-App: staffing` und die gleiche Herkunft.',
                    '**Gleichzeitige Bearbeitung:** `ETag` lesen und als `If-Match` mitsenden. `PATCH` nimmt nur geänderte Felder; eine Unterliste ersetzt immer die ganze Liste.',
                    '**Schulen:** Schulleitung und Leitung Tagesstrukturen sehen nur zugewiesene Schulen; alles andere antwortet mit 404.',
                    '**Papierkorb:** Löschen verschiebt, wo vorgesehen, in den Papierkorb (`is_deleted=true`), `restoration` holt zurück.',
                    '**Zeitangaben** in UTC nach ISO 8601, Kalendertage nach Zürcher Zeit, Mengen als Dezimalzahl.',
                    '**Grenzen:** 120 Anfragen je Minute und Person.',
                    '**Lizenz der Daten:** Die Daten sind Personendaten und nicht zur Weiternutzung freigegeben.',
                ]),
                'license' => ['name' => 'AGPL-3.0-or-later', 'identifier' => 'AGPL-3.0-or-later'],
                'contact' => ['name' => 'EduKSX-Staffing', 'url' => 'https://github.com/MarkusKeller8200/EduKSX-Staffing/issues'],
            ],
            'servers' => [['url' => '/', 'description' => 'Diese Instanz']],
            'tags' => array_map(fn (string $name, string $text): array => ['name' => $name, 'description' => $text], array_keys(self::TAGS), self::TAGS),
            'security' => [['session' => []]],
            'paths' => $self->paths,
            'components' => [
                'securitySchemes' => ['session' => ['type' => 'apiKey', 'in' => 'cookie', 'name' => 'eduksx_staffing_session', 'description' => 'Sitzung nach der Anmeldung']],
                'schemas' => $self->schemas,
            ],
        ];
    }

    public static function json(): string
    {
        return json_encode(self::build(), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
    }

    private function resource(string $slug, Definition $definition): void
    {
        $singular = $this->singular($slug);
        $plural = Str::studly($slug);
        $label = $definition->label();
        $tag = self::RESOURCE_TAGS[$slug] ?? 'Grundlagen';
        $this->entity($singular, $definition);
        $this->page($singular);
        $path = "/api/v1/org/{$slug}";
        $filters = array_keys(array_filter($definition->fields, fn (Field $field): bool => $field->reference() !== null));
        $query = [
            ...array_map(fn (string $name): array => ['name' => $name, 'in' => 'query', 'required' => false, 'description' => 'nur Einträge mit diesem Verweis', 'schema' => ['type' => 'string', 'format' => 'uuid'], 'example' => self::ID], $filters),
            ...($definition->usesTrash() ? [['name' => 'is_deleted', 'in' => 'query', 'required' => false, 'description' => 'nur Einträge im Papierkorb', 'schema' => ['type' => 'boolean', 'default' => false], 'example' => true]] : []),
            ['name' => 'sort', 'in' => 'query', 'required' => false, 'description' => 'created_at oder updated_at, mit «-» absteigend', 'schema' => ['type' => 'string', 'default' => 'created_at'], 'example' => '-updated_at'],
        ];
        $this->add('get', $path, "list{$plural}", "{$label}: Liste", $tag, $definition->read, "{$singular}Page", parameters: $query, isPaged: true);
        $this->add('get', "{$path}/{id}", "get{$singular}", "{$label} lesen", $tag, $definition->read, $singular);
        if ($definition->isWritable()) {
            $this->add('post', $path, "create{$singular}", "{$label} anlegen", $tag, $definition->write, $singular, "{$singular}Input", 201);
            $this->add('patch', "{$path}/{id}", "update{$singular}", "{$label} ändern", $tag, $definition->write, $singular, "{$singular}Changes", hasMatch: true);
            $this->add('delete', "{$path}/{id}", "delete{$singular}", $definition->usesTrash() ? "{$label} in den Papierkorb" : "{$label} löschen", $tag, $definition->write, null, status: 204, hasMatch: true);
        }
        if ($definition->usesTrash()) {
            $this->add('post', "{$path}/{id}/restoration", "restore{$singular}", "{$label} wiederherstellen", $tag, $definition->write, $singular);
        }
    }

    private function own(): void
    {
        $survey = Definitions::get('workload-surveys');
        $fields = array_intersect_key($survey->fields, array_flip(Surveys::OWN_FIELDS));
        $this->schemas['OwnSurveyInput'] = $this->object([...$this->properties($survey->table(), $fields), 'answers' => ['type' => 'array', 'maxItems' => 100, 'description' => 'Antworten auf eigene Fragen der Schule; leer entfernt die Antwort', 'items' => ['$ref' => '#/components/schemas/OwnAnswerInput']]], [], 'Eigene Angaben zur Umfrage, nur geänderte Felder');
        $this->schemas['OwnAnswerInput'] = $this->object(['survey_question_id' => self::uuid(), 'answer' => ['type' => ['string', 'null'], 'maxLength' => 1000, 'example' => 'Dienstag']], ['survey_question_id', 'answer']);
        $this->schemas['OwnWorkloadList'] = $this->object(['data' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/OwnWorkload']]], ['data']);
        $this->schemas['OwnWorkload'] = $this->object(['staff_member_id' => self::uuid(), 'school' => ['type' => 'string'], 'school_year' => ['type' => 'string'], 'status' => ['type' => ['string', 'null']], 'released_at' => ['type' => ['string', 'null'], 'format' => 'date-time'], 'snapshot' => ['type' => ['object', 'null'], 'description' => 'eingefrorener Stand der Freigabe'], 'remark' => ['type' => ['string', 'null']]], ['staff_member_id', 'school', 'school_year', 'status', 'snapshot'], 'Freigegebenes Pensum der eigenen Person');
        $this->schemas['OwnReviewList'] = $this->object(['data' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/StaffReview']]], ['data']);
        $this->schemas['OwnExport'] = ['type' => 'object', 'description' => 'Auskunft über die eigenen Daten nach IDG', 'additionalProperties' => true];
        $this->schemas['StepUpInput'] = $this->object(['code' => ['type' => 'string', 'description' => 'Code aus der App', 'maxLength' => 20, 'example' => '123456']], ['code']);
        $tag = 'Eigene Daten';
        $this->add('get', '/api/v1/me/workload-survey', 'getOwnWorkloadSurvey', 'Eigene Pensenumfrage lesen', $tag, ['own.read'], 'WorkloadSurvey');
        $this->add('patch', '/api/v1/me/workload-survey', 'updateOwnWorkloadSurvey', 'Eigene Pensenumfrage ausfüllen', $tag, ['own.write'], 'WorkloadSurvey', 'OwnSurveyInput', hasMatch: true);
        $this->add('post', '/api/v1/me/workload-survey/submission', 'submitOwnWorkloadSurvey', 'Eigene Pensenumfrage einreichen', $tag, ['own.write'], 'WorkloadSurvey', hasMatch: true);
        $this->add('get', '/api/v1/me/workloads', 'listOwnWorkloads', 'Eigenes freigegebenes Pensum lesen', $tag, ['own.read'], 'OwnWorkloadList');
        $this->add('get', '/api/v1/me/staff-reviews', 'listOwnStaffReviews', 'Eigene freigegebene Gespräche lesen', $tag, ['own.read'], 'OwnReviewList');
        $this->add('get', '/api/v1/me/export', 'exportOwnData', 'Eigene Daten herunterladen', $tag, ['own.read'], 'OwnExport');
        $this->add('post', '/api/v1/me/step-up', 'confirmSecondFactor', 'Mit dem zweiten Faktor bestätigen', $tag, ['own.read'], null, 'StepUpInput', 204);
        $answer = ['type' => 'string', 'maxLength' => 20000, 'description' => 'Antwort des Geräts als JSON (WebAuthn)', 'example' => '{}'];
        $this->schemas['PasskeyOptions'] = ['type' => 'object', 'description' => 'Aufgabe für das Gerät (WebAuthn), einmal und 5 Minuten gültig', 'additionalProperties' => true];
        $this->schemas['PasskeyAnswer'] = $this->object(['passkey' => $answer], ['passkey']);
        $this->schemas['PasskeyInput'] = $this->object(['passkey' => $answer, 'label' => ['type' => 'string', 'maxLength' => 40, 'example' => 'Laptop Büro']], ['passkey', 'label']);
        $this->schemas['Passkey'] = $this->object(['id' => self::uuid(), 'label' => ['type' => 'string'], 'synced' => ['type' => 'boolean', 'description' => 'auf mehreren Geräten verfügbar?'], 'created_on' => ['type' => 'string', 'format' => 'date'], 'last_used_on' => ['type' => ['string', 'null'], 'format' => 'date']], ['id', 'label', 'synced', 'created_on'], 'Eigener Passkey');
        $this->add('post', '/api/v1/me/step-up/passkey/options', 'createStepUpPasskeyOptions', 'Aufgabe für die Bestätigung mit Passkey', $tag, ['own.read'], 'PasskeyOptions');
        $this->add('post', '/api/v1/me/step-up/passkey', 'confirmPasskey', 'Mit Passkey bestätigen', $tag, ['own.read'], null, 'PasskeyAnswer', 204);
        $this->add('post', '/api/v1/me/passkeys/options', 'createPasskeyOptions', 'Aufgabe zum Einrichten eines Passkeys', $tag, ['own.write'], 'PasskeyOptions');
        $this->add('post', '/api/v1/me/passkeys', 'createPasskey', 'Passkey einrichten', $tag, ['own.write'], 'Passkey', 'PasskeyInput', 201);
        $this->add('delete', '/api/v1/me/passkeys/{id}', 'deletePasskey', 'Passkey entfernen', $tag, ['own.write'], null, status: 204);
    }

    private function actions(): void
    {
        $number = ['type' => 'number'];
        $text = ['type' => 'string'];
        $list = fn (string $schema): array => ['type' => 'array', 'items' => ['$ref' => "#/components/schemas/{$schema}"]];
        $this->schemas['PlanCalculation'] = $this->object(['staffing_plan_id' => self::uuid(), 'staffing' => ['type' => 'object', 'description' => 'VZE und Wochenlektionen aus der Stellenformel', 'additionalProperties' => $number], 'growth' => ['type' => ['object', 'null'], 'description' => 'Veränderung nach dem Stichtag: students, fte, lessons und is_credit; null = keine neue Schülerzahl erfasst', 'additionalProperties' => true], 'resources' => $list('ResourceUsage')], ['staffing_plan_id', 'staffing', 'growth', 'resources'], 'Stellenplan mit Ressourcen');
        $this->schemas['ResourceUsage'] = $this->object(['resource_id' => self::uuid(), 'code' => $text, 'name' => $text, 'unit' => $text, 'budget' => $number, 'required' => $number, 'planned' => $number, 'balance' => $number, 'released' => ['type' => 'number', 'description' => 'nur freigegebene Pensen'], 'budget_fte' => $number, 'planned_fte' => $number], ['resource_id', 'code', 'budget', 'planned', 'balance'], 'Budget, Bedarf, Verplant und Saldo');
        $this->schemas['PlanMatrix'] = $this->object(['subjects' => ['type' => 'array', 'items' => ['type' => 'object']], 'rows' => ['type' => 'array', 'items' => ['type' => 'object']]], ['subjects', 'rows'], 'Klassen, Fächer und zugeteilte Personen');
        $this->schemas['Workload'] = ['type' => 'object', 'description' => 'Pensum einer Person mit Rechnungsweg und Hinweisen', 'properties' => ['staff_member_id' => self::uuid(), 'lessons' => $number, 'workload_percent' => $number, 'total_percent' => $number, 'findings' => $list('Finding')], 'required' => ['staff_member_id', 'total_percent', 'findings'], 'additionalProperties' => true];
        $this->schemas['Finding'] = $this->object(['key' => $text, 'text' => $text, 'law' => ['type' => ['object', 'null'], 'description' => 'Rechtsgrundlage']], ['key', 'text'], 'Hinweis einer Prüfregel');
        $this->schemas['WorkloadList'] = $this->object(['data' => $list('Workload')], ['data']);
        $this->schemas['Check'] = $this->object(['level' => ['type' => 'string', 'enum' => ['info', 'warning', 'error']], 'area' => ['type' => 'string', 'enum' => ['class', 'person', 'resource']], 'subject' => $text, 'text' => $text], ['level', 'area', 'subject', 'text'], 'Hinweis zur Planung');
        $this->schemas['CheckList'] = $this->object(['data' => $list('Check')], ['data']);
        $this->schemas['VzeToolData'] = ['type' => 'object', 'description' => 'Werte für die Eingabezellen des VZE-Tools; die Datei bleibt im Browser', 'additionalProperties' => true];
        $this->schemas['ReleaseComparison'] = $this->object(['is_changed' => ['type' => 'boolean'], 'released' => ['type' => 'object'], 'current' => ['type' => 'object'], 'added' => ['type' => 'array', 'items' => $text], 'removed' => ['type' => 'array', 'items' => $text]], ['is_changed', 'released', 'current', 'added', 'removed'], 'Freigegebener und aktueller Stand');
        $this->schemas['ReleaseList'] = $this->object(['data' => $list('Release')], ['data']);
        $this->schemas['BudgetLockInput'] = $this->object(['is_budget_locked' => ['type' => 'boolean', 'description' => 'gesperrt?']], ['is_budget_locked']);
        $this->schemas['CareReleaseInput'] = $this->object(['is_care_released' => ['type' => 'boolean', 'description' => 'freigegeben?']], ['is_care_released']);
        $this->schemas['RolloverInput'] = $this->object(['school_year_id' => self::uuid('Ziel'), 'with_allocations' => ['type' => 'boolean', 'description' => 'Zuteilungen als Entwurf mitnehmen']], ['school_year_id', 'with_allocations']);
        $this->schemas['ReleaseInput'] = $this->object(['remark' => ['type' => ['string', 'null'], 'maxLength' => 1000, 'description' => 'Bemerkung für die Schulverwaltung']], []);
        $this->schemas['EmploymentInput'] = $this->object(['administration_note' => ['type' => ['string', 'null'], 'maxLength' => 1000, 'description' => 'Rückmeldung an die Schulleitung']], []);
        $this->schemas['PeopleSelection'] = $this->object(['staffing_plan_id' => self::uuid('Planung'), 'staff_member_ids' => ['type' => 'array', 'maxItems' => 500, 'items' => self::uuid()]], ['staffing_plan_id', 'staff_member_ids']);
        $this->schemas['InvitationResult'] = $this->object(['invited' => ['type' => 'integer'], 'reminded' => ['type' => 'integer']], ['invited', 'reminded']);
        $this->schemas['CreatedLessons'] = $this->object(['created' => ['type' => 'integer', 'description' => 'Anzahl neuer Einsätze']], ['created']);
        $day = ['type' => 'string', 'format' => 'date'];
        $this->schemas['TargetHours'] = $this->object(['school_year' => $this->object(['name' => $text, 'starts_on' => $day, 'ends_on' => $day], ['name', 'starts_on', 'ends_on']), 'data' => $list('TargetHoursEntry')], ['school_year', 'data'], 'Soll-Arbeitszeit eines Schuljahrs aus freigegebenen Pensen');
        $this->schemas['TargetHoursEntry'] = $this->object(['staff_member_id' => self::uuid(), 'platform_id' => ['type' => ['string', 'null'], 'format' => 'uuid', 'description' => 'Kennung in EduKSX-Ident'], 'status' => ['type' => 'string', 'enum' => ['released', 'employed']], 'released_at' => ['type' => 'string', 'format' => 'date-time'], 'workload_percent' => $number, 'net_annual_hours' => ['type' => 'number', 'description' => 'Netto-Jahresarbeitszeit bei 100 %'], 'target_hours' => ['type' => 'number', 'description' => 'Soll im Schuljahr']], ['staff_member_id', 'platform_id', 'status', 'released_at', 'workload_percent', 'net_annual_hours', 'target_hours']);
        $this->schemas['SubstituteList'] = $this->object(['subjects' => ['type' => 'array', 'items' => $text, 'description' => 'Fächer der abwesenden Person'], 'data' => $list('Substitute')], ['subjects', 'data']);
        $this->schemas['Substitute'] = $this->object(['staff_member_id' => self::uuid(), 'name' => $text, 'is_pool' => ['type' => 'boolean', 'description' => 'gehört zum Pool der Stellvertretungen'], 'subjects' => ['type' => 'array', 'items' => $text, 'description' => 'gemeinsame Fächer'], 'total_percent' => $number, 'free_lessons' => ['type' => 'number', 'description' => 'Wochenlektionen bis zum Höchstpensum'], 'blocked_times' => ['type' => ['string', 'null'], 'description' => 'Sperrzeiten aus der Umfrage, nur für die Schulleitung']], ['staff_member_id', 'name', 'is_pool', 'subjects', 'total_percent', 'free_lessons', 'blocked_times']);
        $this->schemas['ReportInput'] = $this->object(['held_on' => ['type' => 'string', 'format' => 'date', 'example' => '2027-10-04'], 'lessons' => ['type' => 'number', 'minimum' => 0, 'maximum' => 12, 'example' => 5]], ['held_on', 'lessons']);

        $org = '/api/v1/org';
        foreach ([['calculation', 'getPlanCalculation', 'Stellenplan berechnen', 'PlanCalculation'], ['matrix', 'getPlanMatrix', 'Matrix Klasse, Fach, Lehrperson', 'PlanMatrix'], ['workloads', 'listPlanWorkloads', 'Pensen aller Personen', 'WorkloadList'], ['checks', 'listPlanChecks', 'Hinweise zur Planung', 'CheckList'], ['vze-tool', 'getPlanVzeTool', 'Werte für das VZE-Tool', 'VzeToolData']] as [$suffix, $id, $summary, $schema]) {
            $this->add('get', "{$org}/staffing-plans/{id}/{$suffix}", $id, $summary, 'Berechnung', ['planning.read_school'], $schema);
        }
        $this->add('get', "{$org}/staff-members/{id}/workload", 'getStaffMemberWorkload', 'Pensum einer Person', 'Berechnung', ['planning.read_school'], 'Workload');
        $this->add('post', "{$org}/staffing-plans/{id}/budget-lock", 'lockPlanBudget', 'Budget sperren oder entsperren', 'Planung', ['releases.employ'], 'StaffingPlan', 'BudgetLockInput', hasMatch: true);
        $this->add('post', "{$org}/staffing-plans/{id}/care-release", 'releasePlanCare', 'Tagesstrukturen freigeben', 'Tagesstrukturen', ['care.write'], 'StaffingPlan', 'CareReleaseInput', hasMatch: true);
        $this->add('post', "{$org}/staffing-plans/{id}/rollover", 'rolloverPlan', 'Planung ins Folgejahr übernehmen', 'Planung', ['parameters.write'], 'StaffingPlan', 'RolloverInput', 201);
        $this->add('post', "{$org}/classes/{id}/lessons", 'createClassLessons', 'Fehlende Klassenlektionen aus der Lektionentafel', 'Planung', ['planning.write'], 'CreatedLessons');
        $this->add('post', "{$org}/staff-members/{id}/release", 'releaseStaffMember', 'Pensum freigeben', 'Freigaben', ['releases.write'], 'Release', 'ReleaseInput', 201);
        $this->add('post', "{$org}/releases/bulk", 'releaseStaffMembers', 'Mehrere Pensen freigeben', 'Freigaben', ['releases.write'], 'ReleaseList', 'PeopleSelection', 201);
        $this->add('get', "{$org}/releases/{id}/comparison", 'getReleaseComparison', 'Freigabe mit aktuellem Stand vergleichen', 'Freigaben', ['planning.read_school'], 'ReleaseComparison');
        $this->add('post', "{$org}/releases/{id}/withdrawal", 'withdrawRelease', 'Freigabe zurückziehen', 'Freigaben', ['releases.write'], 'Release', hasMatch: true);
        $this->add('post', "{$org}/releases/{id}/employment", 'employRelease', 'Als angestellt melden', 'Freigaben', ['releases.employ'], 'Release', 'EmploymentInput', hasMatch: true);
        $this->add('post', "{$org}/releases/{id}/acknowledgement", 'acknowledgeRelease', 'Änderung nach der Freigabe quittieren', 'Freigaben', ['releases.employ'], 'Release', hasMatch: true);
        $this->add('post', "{$org}/workload-surveys/invitations", 'inviteToSurvey', 'Zur Pensenumfrage einladen oder erinnern', 'Abläufe', ['surveys.manage'], 'InvitationResult', 'PeopleSelection');
        $this->add('post', "{$org}/workload-surveys/{id}/application", 'applyWorkloadSurvey', 'Pensenwunsch in die Planung übernehmen', 'Abläufe', ['surveys.manage'], 'WorkloadSurvey', hasMatch: true);
        $this->add('get', "{$org}/staffing-plans/{id}/target-hours", 'listPlanTargetHours', 'Soll-Arbeitszeit aus freigegebenen Pensen', 'Freigaben', ['planning.read_school'], 'TargetHours');
        $this->add('get', "{$org}/absences/{id}/substitutes", 'listAbsenceSubstitutes', 'Vorschläge für eine Stellvertretung', 'Abläufe', ['absences.write'], 'SubstituteList');
        $this->add('post', "{$org}/absences/{id}/reports", 'reportAbsenceLessons', 'Gehaltene Lektionen eines Tages erfassen', 'Abläufe', ['absences.write'], 'Absence', 'ReportInput', hasMatch: true);
    }

    private function administration(): void
    {
        $roles = array_column(Role::cases(), 'value');
        $user = [
            'name' => ['type' => 'string', 'maxLength' => 120, 'example' => 'Lea Muster'], 'short_name' => ['type' => ['string', 'null'], 'maxLength' => 10, 'example' => 'LMu'],
            'email' => ['type' => ['string', 'null'], 'format' => 'email', 'maxLength' => 254, 'description' => 'leer = Person ohne Anmeldung', 'example' => 'lea.muster@schule.example'],
            'role' => ['type' => 'string', 'enum' => $roles], 'school_ids' => ['type' => 'array', 'items' => self::uuid(), 'description' => 'nur für Schulleitung und Leitung Tagesstrukturen'],
        ];
        $this->schemas['UserInput'] = $this->object($user, ['name', 'role']);
        $this->schemas['User'] = $this->object(['id' => self::uuid(), ...$user, 'has_two_factor' => ['type' => 'boolean'], 'is_active' => ['type' => 'boolean'], 'last_login_on' => ['type' => ['string', 'null'], 'format' => 'date'], 'setup_link' => ['type' => ['string', 'null'], 'description' => 'nur beim Anlegen'], 'lock_version' => ['type' => 'integer']], ['id', 'name', 'role', 'is_active', 'lock_version'], 'Person mit oder ohne Konto');
        $this->page('User');
        $this->schemas['UserActiveInput'] = $this->object(['is_active' => ['type' => 'boolean', 'description' => 'entsperrt?']], ['is_active']);
        $this->schemas['SetupLink'] = $this->object(['setup_link' => ['type' => 'string', 'description' => 'einmal verwendbar']], ['setup_link']);
        $this->schemas['Imprint'] = $this->object(array_fill_keys(['operator', 'address', 'contact', 'privacy_contact'], ['type' => ['string', 'null'], 'maxLength' => 300]), ['operator', 'address', 'contact', 'privacy_contact'], 'Angaben der Betreiberin');
        $tag = 'Administration';
        $manage = ['accounts.manage'];
        $this->add('get', '/api/v1/org/users', 'listUsers', 'Konten: Liste', $tag, $manage, 'UserPage', isPaged: true);
        $this->add('post', '/api/v1/org/users', 'createUser', 'Konto anlegen', $tag, $manage, 'User', 'UserInput', 201);
        $this->add('put', '/api/v1/org/users/{id}', 'updateUser', 'Konto ändern', $tag, $manage, 'User', 'UserInput', hasMatch: true);
        $this->add('put', '/api/v1/org/users/{id}/active', 'setUserActive', 'Konto sperren oder entsperren', $tag, $manage, 'User', 'UserActiveInput', hasMatch: true);
        $this->add('post', '/api/v1/org/users/{id}/setup-link', 'createUserSetupLink', 'Neuer Link zum Setzen des Passworts', $tag, $manage, 'SetupLink', hasMatch: true);
        $this->add('delete', '/api/v1/org/users/{id}/two-factor', 'resetUserTwoFactor', 'Zweiten Faktor zurücksetzen', $tag, $manage, 'User', hasMatch: true);
        $this->add('get', '/api/v1/org/imprint', 'getImprint', 'Angaben der Betreiberin lesen', $tag, ['system.read'], 'Imprint');
        $this->add('put', '/api/v1/org/imprint', 'updateImprint', 'Angaben der Betreiberin ändern', $tag, ['system.write'], 'Imprint', 'Imprint');
    }

    private function common(): void
    {
        $this->schemas['Problem'] = [...$this->object([
            'type' => ['type' => 'string', 'description' => 'Adresse des Fehlertyps'], 'title' => ['type' => 'string'], 'status' => ['type' => 'integer'], 'detail' => ['type' => 'string'], 'code' => ['type' => 'string', 'description' => 'fester Fehlerschlüssel'], 'request_id' => ['type' => 'string'],
            'errors' => ['type' => 'object', 'additionalProperties' => ['type' => 'array', 'items' => ['type' => 'string']], 'description' => 'Meldungen je Feld'],
        ], ['type', 'title', 'status', 'code'], 'Fehler nach RFC 9457')];
        $this->schemas['PageMeta'] = $this->object(['limit' => ['type' => 'integer'], 'next_cursor' => ['type' => ['string', 'null']], 'has_more' => ['type' => 'boolean']], ['limit', 'next_cursor', 'has_more']);
        $this->schemas['PageLinks'] = $this->object(['next' => ['type' => ['string', 'null']]], ['next']);
    }

    private function entity(string $name, Definition $definition): void
    {
        $table = $definition->table();
        $children = [];
        $inputChildren = [];
        foreach ($definition->children as $key => $child) {
            $childTable = (new $child->model)->getTable();
            $schema = $name.Str::studly(Str::singular($key));
            $this->schemas[$schema] = $this->object($this->properties($childTable, $child->fields), $this->required($child->fields), StaffingTables::all()[$childTable]['table'][0].': '.StaffingTables::all()[$childTable]['table'][1]);
            $children[$key] = $inputChildren[$key] = ['type' => 'array', 'items' => ['$ref' => "#/components/schemas/{$schema}"]];
        }
        $trash = $definition->usesTrash() ? ['deleted_at' => ['type' => 'string', 'format' => 'date-time', 'description' => 'nur im Papierkorb']] : [];
        $this->schemas[$name] = $this->object(
            ['id' => self::uuid(), ...$this->properties($table, $definition->fields), ...$children, ...$trash, 'lock_version' => ['type' => 'integer', 'description' => 'Bearbeitungsstand']],
            ['id', ...array_keys($definition->fields), ...array_keys($children), 'lock_version'],
            $definition->label().': '.StaffingTables::all()[$table]['table'][1],
        );
        if ($definition->isWritable()) {
            $fields = $definition->writableFields();
            $properties = $this->properties($table, $fields);
            $required = $this->required($fields);
            if ($name === 'StaffMember') {
                // neue Person ohne Konto: Name statt Kennung
                $properties += ['person_name' => ['type' => 'string', 'maxLength' => 120, 'description' => 'Name einer neuen Person, statt user_id'], 'person_short_name' => ['type' => ['string', 'null'], 'maxLength' => 10, 'description' => 'Kürzel einer neuen Person']];
                $required = array_values(array_diff($required, ['user_id']));
            }
            $this->schemas["{$name}Input"] = $this->object([...$properties, ...$inputChildren], $required, "{$definition->label()} anlegen");
            $this->schemas["{$name}Changes"] = $this->object([...$this->properties($table, $fields), ...$inputChildren], [], "{$definition->label()} ändern, nur geänderte Felder");
        }
    }

    private function page(string $name): void
    {
        $this->schemas["{$name}Page"] = $this->object(['data' => ['type' => 'array', 'items' => ['$ref' => "#/components/schemas/{$name}"]], 'meta' => ['$ref' => '#/components/schemas/PageMeta'], 'links' => ['$ref' => '#/components/schemas/PageLinks']], ['data', 'meta', 'links']);
    }

    /**
     * @param  array<string, Field>  $fields
     * @return array<string, mixed>
     */
    private function properties(string $table, array $fields): array
    {
        $columns = StaffingTables::all()[$table]['columns'];
        $result = [];
        foreach ($fields as $name => $field) {
            $enum = $field->enum();
            $schema = match ($field->type) {
                'string' => ['type' => 'string', 'maxLength' => (int) $field->argument],
                'text' => ['type' => 'string', 'maxLength' => 20000],
                'integer' => ['type' => 'integer', 'minimum' => 0],
                'decimal' => ['type' => 'number', 'minimum' => 0, 'multipleOf' => 10 ** -$field->precision()['scale']],
                'boolean' => ['type' => 'boolean'],
                'date' => ['type' => 'string', 'format' => 'date'],
                'time' => ['type' => 'string', 'pattern' => '^([01][0-9]|2[0-3]):[0-5][0-9]$'],
                'timestamp' => ['type' => 'string', 'format' => 'date-time'],
                'uuid', 'ref' => ['type' => 'string', 'format' => 'uuid'],
                'json' => ['type' => 'object', 'additionalProperties' => true],
                'enum' => ['type' => 'string', 'enum' => array_column($enum !== null ? $enum::cases() : [], 'value')],
                default => throw new \LogicException("Unbekannter Typ {$field->type}"),
            };
            if ($field->isNullable) {
                $schema['type'] = [$schema['type'], 'null'];
                if (isset($schema['enum'])) {
                    $schema['enum'][] = null;
                }
            }
            if ($field->hasDefault()) {
                $schema['default'] = $field->default();
            }
            $schema['description'] = trim($columns[$name][1].(isset($columns[$name][2]) && $columns[$name][2] !== '' ? ': '.$columns[$name][2] : ''));
            $result[$name] = $schema;
        }

        return $result;
    }

    /**
     * @param  array<string, Field>  $fields
     * @return list<string>
     */
    private function required(array $fields): array
    {
        return array_keys(array_filter($fields, fn (Field $field): bool => ! $field->isOptional()));
    }

    /**
     * @param  array<string, mixed>  $properties
     * @param  list<string>  $required
     * @return array<string, mixed>
     */
    private function object(array $properties, array $required, string $description = ''): array
    {
        return array_filter(['type' => 'object', 'description' => $description, 'properties' => $properties, 'required' => $required], fn (mixed $value): bool => $value !== '' && $value !== []);
    }

    /**
     * @param  list<string>  $abilities
     * @param  list<array<string, mixed>>  $parameters
     */
    private function add(string $method, string $path, string $id, string $summary, string $tag, array $abilities, ?string $response, ?string $body = null, int $status = 200, bool $hasMatch = false, array $parameters = [], bool $isPaged = false): void
    {
        $problem = fn (string $text): array => ['description' => $text, 'content' => ['application/problem+json' => ['schema' => ['$ref' => '#/components/schemas/Problem']]]];
        if (str_contains($path, '{id}')) {
            array_unshift($parameters, ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string', 'format' => 'uuid'], 'example' => self::ID]);
        }
        if ($isPaged) {
            $parameters[] = ['name' => 'cursor', 'in' => 'query', 'required' => false, 'description' => 'Cursor aus meta', 'schema' => ['type' => 'string'], 'example' => 'eyJpZCI6MTIwfQ'];
            $parameters[] = ['name' => 'limit', 'in' => 'query', 'required' => false, 'description' => 'Einträge je Seite', 'schema' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 200, 'default' => 50], 'example' => 50];
        }
        if ($hasMatch) {
            $parameters[] = ['name' => 'If-Match', 'in' => 'header', 'required' => true, 'description' => 'ETag des gelesenen Stands', 'schema' => ['type' => 'string'], 'example' => '"'.self::ID.'.3"'];
        }
        $responses = [
            (string) $status => $response === null ? ['description' => 'Erfolg ohne Inhalt'] : ['description' => 'Erfolg', 'content' => ['application/json' => ['schema' => ['$ref' => "#/components/schemas/{$response}"]]]],
            '401' => $problem('Nicht angemeldet'),
            '403' => $problem('Kein Recht oder Anfrage nicht aus der Anwendung'),
        ];
        if (str_contains($path, '{id}') || str_contains($path, 'workload-survey')) {
            $responses['404'] = $problem('Nicht gefunden oder nicht sichtbar');
        }
        if ($method !== 'get') {
            $responses['409'] = $problem('Passt nicht zum Stand der Daten');
        }
        if ($hasMatch) {
            $responses['412'] = $problem('Inzwischen geändert');
        }
        if ($body !== null || $isPaged) {
            $responses['422'] = $problem('Angaben unvollständig oder falsch');
        }
        if ($hasMatch) {
            $responses['428'] = $problem('If-Match fehlt');
        }
        $responses['429'] = $problem('Zu viele Anfragen');
        ksort($responses);
        $this->paths[$path][$method] = [
            'operationId' => $id,
            'summary' => $summary,
            'description' => $summary.'.'.(count($abilities) > 1 ? ' Eines dieser Rechte genügt: '.implode(', ', $abilities).'.' : ''),
            'tags' => [$tag],
            'x-eduksx-ability' => $abilities[0],
            ...($parameters !== [] ? ['parameters' => $parameters] : []),
            ...($body !== null ? ['requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => ['$ref' => "#/components/schemas/{$body}"]]]]] : []),
            'responses' => $responses,
            'security' => [['session' => []]],
        ];
    }

    private function singular(string $slug): string
    {
        return Str::studly(Str::singular($slug));
    }

    /** @return array<string, string> */
    private static function uuid(string $description = 'Kennung'): array
    {
        return ['type' => 'string', 'format' => 'uuid', 'description' => $description];
    }
}
