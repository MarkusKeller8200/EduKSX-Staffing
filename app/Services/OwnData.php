<?php

namespace App\Services;

use App\Api\Definitions;
use App\Data\StaffingTables;
use App\Enums\ReleaseStatus;
use App\Models\Absence;
use App\Models\DossierEntry;
use App\Models\MidYearChange;
use App\Models\Release;
use App\Models\School;
use App\Models\SchoolAssignment;
use App\Models\StaffMember;
use App\Models\StaffReview;
use App\Models\User;
use App\Models\WorkloadSurvey;
use App\Models\WorkloadSurveyAnswer;
use Carbon\CarbonImmutable;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Data\DataChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Was eine Person über sich selbst sieht (STF-NF-01): eigene Umfrage, freigegebenes Pensum und freigegebene Gespräche. */
final class OwnData
{
    /** @return Builder<StaffMember> */
    public static function members(User $user): Builder
    {
        return StaffMember::query()->where('user_id', $user->id);
    }

    /** @return Builder<WorkloadSurvey> */
    public static function surveys(User $user): Builder
    {
        return WorkloadSurvey::query()->whereIn('staff_member_id', self::members($user)->select('id'));
    }

    /**
     * Pensen je Planung. Gezeigt wird nur der freigegebene Stand, nie ein Entwurf der Schulleitung.
     *
     * @return list<array<string, mixed>>
     */
    public static function workloads(User $user): array
    {
        $rows = [];
        foreach (self::members($user)->with(['staffingPlan.school', 'staffingPlan.schoolYear'])->get()->sortByDesc('staffingPlan.schoolYear.starts_on') as $member) {
            $release = Release::query()->where('staff_member_id', $member->id)->whereIn('status', [ReleaseStatus::Released->value, ReleaseStatus::Employed->value])->first();
            $rows[] = [
                'staff_member_id' => $member->id,
                'school' => $member->staffingPlan->school->name,
                'school_year' => $member->staffingPlan->schoolYear->name,
                'status' => $release?->status->value,
                'released_at' => $release?->released_at->format('Y-m-d\TH:i:s\Z'),
                'snapshot' => $release !== null ? array_diff_key($release->snapshot, ['resources' => 0]) : null,
                'remark' => $release !== null ? $member->workload_remark : null,
            ];
        }

        return $rows;
    }

    /** @return list<array<string, mixed>> freigegebene Gespräche */
    public static function reviews(User $user): array
    {
        return array_values(StaffReview::query()->where('user_id', $user->id)->where('is_shared', true)->orderByDesc('held_on')->get()
            ->map(fn (StaffReview $review): array => array_diff_key(Definitions::get('staff-reviews')->present($review), ['preparation' => 0, 'is_shared_with_administration' => 0]))->all());
    }

    /** @return list<array<string, mixed>> freigegebene Einträge im Dossier */
    public static function dossier(User $user): array
    {
        return array_values(DossierEntry::query()->with('dossierCategory')->where('user_id', $user->id)->where('is_shared', true)->orderByDesc('entry_on')->get()
            ->map(fn (DossierEntry $entry): array => ['id' => $entry->id, 'category' => $entry->dossierCategory->name, 'title' => $entry->title, 'entry_on' => substr($entry->entry_on, 0, 10), 'note' => $entry->note, 'document_uri' => $entry->document_uri])->all());
    }

    /**
     * Änderungsverlauf zu den eigenen Daten (Auflage 9): wann, was und ob es die Person selbst war. Wer sonst gehandelt
     * hat, steht nicht da; darüber gibt die Schule Auskunft. Gespräche und Einträge erscheinen erst, wenn sie freigegeben
     * sind, und ohne Feldnamen. Zuteilungen des Entwurfs fehlen, sie stehen in der Freigabe.
     *
     * @param  array<array-key, mixed>  $memberIds
     * @return list<array{occurred_at: string, subject: string, action: string, fields: list<string>, by_self: bool}>
     */
    private static function changes(User $user, array $memberIds): array
    {
        $subjects = [
            'users' => [$user->id],
            // auch entzogene Schulen: Die Zeile ist weg, ihr Verlauf nicht
            'school_assignments' => DB::table(DataChanges::table())->where('subject_type', 'school_assignments')->where('changes->user_id->new', $user->id)->pluck('subject_id')->all(),
            'staff_members' => $memberIds,
            'workload_surveys' => self::surveys($user)->pluck('id')->all(),
            'releases' => Release::query()->whereIn('staff_member_id', $memberIds)->pluck('id')->all(),
            'mid_year_changes' => MidYearChange::withTrashed()->whereIn('staff_member_id', $memberIds)->pluck('id')->all(),
            'absences' => Absence::withTrashed()->whereIn('staff_member_id', $memberIds)->pluck('id')->all(),
            'staff_reviews' => StaffReview::query()->where('user_id', $user->id)->where('is_shared', true)->pluck('id')->all(),
            'dossier_entries' => DossierEntry::query()->where('user_id', $user->id)->where('is_shared', true)->pluck('id')->all(),
        ];
        $catalogue = StaffingTables::all();
        $rows = [];
        foreach ($subjects as $table => $ids) {
            foreach (array_chunk(array_values($ids), 500) as $chunk) {
                foreach (DB::table(DataChanges::table())->where('subject_type', $table)->whereIn('subject_id', $chunk)->get(['occurred_at', 'action', 'changes', 'actor_id']) as $change) {
                    $rows[] = [
                        'occurred_at' => CarbonImmutable::parse($change->occurred_at, 'UTC')->format('Y-m-d\TH:i:s\Z'),
                        'subject' => $catalogue[$table]['table'][0],
                        'action' => (string) $change->action,
                        'fields' => in_array($table, ['staff_reviews', 'dossier_entries'], true) ? [] : array_map(fn (string $column): string => $catalogue[$table]['columns'][$column][1] ?? $column, array_map(strval(...), array_keys((array) json_decode((string) $change->changes, true)))),
                        'by_self' => $change->actor_id === $user->id,
                    ];
                }
            }
        }
        usort($rows, fn (array $a, array $b): int => $b['occurred_at'] <=> $a['occurred_at']);

        return $rows;
    }

    /**
     * Auskunft nach IDG § 20 für das eigene Konto. Nicht freigegebene Gespräche und Einträge nennt sie nur als Anzahl;
     * über deren Herausgabe entscheidet die Schule.
     *
     * @return array<string, mixed>
     */
    public static function export(User $user): array
    {
        $members = StaffMember::withTrashed()->with('subjects')->where('user_id', $user->id)->get();
        $ids = $members->modelKeys();
        $releases = Release::query()->whereIn('staff_member_id', $ids)->orderBy('released_at')->get();
        $changes = MidYearChange::withTrashed()->with('class')->whereIn('staff_member_id', $ids)->get();
        $schools = School::query()->whereIn('id', SchoolAssignment::query()->where('user_id', $user->id)->select('school_id'))->orderBy('name')->pluck('name');

        return [
            'person' => ['name' => $user->name, 'short_name' => $user->short_name, 'email' => $user->email, 'role' => $user->role->value],
            'schools' => array_values($schools->all()),
            'planning' => array_values($members->map(fn (StaffMember $member): array => array_diff_key(Definitions::get('staff-members')->present($member), ['remark' => 0]))->all()),
            'workloads' => self::workloads($user),
            // auch zurückgezogene und ersetzte Freigaben
            'releases' => array_values($releases->map(fn (Release $release): array => ['status' => $release->status->value, 'released_at' => $release->released_at->format('Y-m-d\TH:i:s\Z'), 'employed_at' => $release->employed_at?->format('Y-m-d\TH:i:s\Z'), 'snapshot' => array_diff_key($release->snapshot, ['resources' => 0])])->all()),
            'mid_year_changes' => array_values($changes->map(fn (MidYearChange $change): array => ['type' => $change->change_type, 'class' => $change->class?->code, 'weekly_lessons' => (float) $change->weekly_lessons, 'starts_on' => substr($change->starts_on, 0, 10), 'status' => $change->status->value])->all()),
            'workload_surveys' => array_values(self::surveys($user)->with('answers.question')->get()->map(fn (WorkloadSurvey $survey): array => [
                ...Definitions::get('workload-surveys')->present($survey),
                'answers' => array_values($survey->answers->map(fn (WorkloadSurveyAnswer $answer): array => ['question' => $answer->question->question, 'answer' => $answer->answer])->all()),
            ])->all()),
            'absences' => array_values(Absence::withTrashed()->with('reports')->whereIn('staff_member_id', $ids)->get()->map(Definitions::get('absences')->present(...))->all()),
            // eigene Einsätze als Stellvertretung, ohne Angaben zur vertretenen Person
            'substitutions' => array_values(Absence::withTrashed()->with('reports')->whereIn('substitute_id', $ids)->get()->map(fn (Absence $absence): array => array_diff_key(Definitions::get('absences')->present($absence), ['staff_member_id' => 0, 'reason' => 0]))->all()),
            'staff_reviews' => self::reviews($user),
            'dossier_entries' => self::dossier($user),
            'passkeys' => Passkeys::forOwner($user->id),
            'account_changes_by_others' => AccountNotices::recent($user),
            'changes' => self::changes($user, $ids),
            'not_shared' => [
                'staff_reviews' => StaffReview::withTrashed()->where('user_id', $user->id)->where(fn ($query) => $query->where('is_shared', false)->orWhereNotNull('deleted_at'))->count(),
                'dossier_entries' => DossierEntry::withTrashed()->where('user_id', $user->id)->where(fn ($query) => $query->where('is_shared', false)->orWhereNotNull('deleted_at'))->count(),
                'planning_remarks' => $members->whereNotNull('remark')->count(),
                'release_remarks' => $releases->filter(fn (Release $release): bool => $release->remark !== null || $release->administration_note !== null)->count(),
                'draft_workloads' => $members->whereNotIn('id', $releases->pluck('staff_member_id'))->count(),
                'mid_year_change_reasons' => $changes->count(),
            ],
        ];
    }
}
