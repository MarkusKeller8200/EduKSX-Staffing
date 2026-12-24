<?php

namespace App\Console\Commands;

use App\Api\Definitions;
use App\Models\Absence;
use App\Models\Assignment;
use App\Models\CareOffering;
use App\Models\Deadline;
use App\Models\DossierCategory;
use App\Models\DossierEntry;
use App\Models\JobDuty;
use App\Models\MidYearChange;
use App\Models\PlanResource;
use App\Models\Release;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\StaffingPlan;
use App\Models\StaffMember;
use App\Models\StaffReview;
use App\Models\User;
use App\Models\WorkloadSurvey;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/** Fristen durchsetzen (STF-P-06, G-04): Papierkorb, Umfragen, Ausfälle, Dossier, ganze Planungen, Verlauf und Ereignisse. */
class PruneExpired extends Command
{
    public const LAST_RUN = 'staffing.retention.last_run';

    protected $signature = 'staffing:loeschfristen {--ausfuehren : wirklich löschen; ohne Angabe nur zählen}';

    protected $description = 'Planung, Umfragen, Ausfälle, Dossier und Papierkorb nach Ablauf der Fristen löschen';

    private int $postponed = 0;

    public function handle(): int
    {
        $isRun = (bool) $this->option('ausfuehren');
        DB::transaction(function () use ($isRun): void {
            foreach (['Pensenumfragen' => $this->surveys($isRun), 'Ausfälle' => $this->absences($isRun), 'Dossiereinträge' => $this->dossier($isRun), 'Gespräche' => $this->reviews($isRun), 'Planungen' => $this->plans($isRun), 'Papierkorb' => $this->trash($isRun), 'Konten ohne Planung' => $this->people($isRun)] as $label => $count) {
                $this->components->twoColumnDetail($label, (string) $count);
            }
            $years = max(array_map(fn (string $key): int => (int) config("staffing.retention.{$key}"), ['plan_years', 'absence_years', 'dossier_years']));
            $changes = DB::table('data_changes')->where('occurred_at', '<', now()->subYears($years));
            $events = DB::table('outbox_events')->where('occurred_at', '<', now()->subDays((int) config('staffing.retention.outbox_days')));
            $this->components->twoColumnDetail('Änderungsverlauf', (string) ($isRun ? $changes->delete() : $changes->count()));
            $this->components->twoColumnDetail('Ereignisse', (string) ($isRun ? $events->delete() : $events->count()));
        });
        $this->components->twoColumnDetail('Zurückgestellt, weil noch verwendet', (string) $this->postponed);
        $this->components->twoColumnDetail('Sicherungen vor dem Start', (string) $this->backups($isRun));
        if ($this->postponed > 0) {
            Log::warning('staffing.retention.postponed', ['count' => $this->postponed]);
        }
        if ($isRun) {
            Cache::forever(self::LAST_RUN, now()->toIso8601ZuluString());   // Seite «System» warnt, wenn der Lauf ausbleibt
        }
        $this->components->info($isRun ? 'Fristen durchgesetzt.' : 'Nur gezählt; löschen mit --ausfuehren.');

        return self::SUCCESS;
    }

    private function surveys(bool $isRun): int
    {
        $plans = StaffingPlan::query()->whereIn('school_year_id', $this->yearsBefore('survey_years'))->select('id');
        $query = WorkloadSurvey::query()->whereIn('staff_member_id', StaffMember::withTrashed()->whereIn('staffing_plan_id', $plans)->select('id'));

        return $isRun ? $query->delete() : $query->count();
    }

    private function absences(bool $isRun): int
    {
        $query = Absence::withTrashed()->where('valid_until', '<', $this->before((int) config('staffing.retention.absence_years')));

        return $isRun ? $query->forceDelete() : $query->count();
    }

    /**
     * Frist je Kategorie ab Datum des Eintrags (ST-I6). Ohne eigene Frist bleibt ein Eintrag, solange die Person
     * geplant ist, und die Vorgabe läuft ab dem Ende ihrer letzten Planung.
     */
    private function dossier(bool $isRun): int
    {
        $count = 0;
        foreach (DossierCategory::query()->get() as $category) {
            $query = DossierEntry::withTrashed()->where('dossier_category_id', $category->id);
            $category->retention_years !== null ? $query->where('entry_on', '<', $this->before($category->retention_years)) : $this->afterLeaving($query, 'entry_on');
            $count += $isRun ? $query->forceDelete() : $query->count();
        }

        return $count;
    }

    private function reviews(bool $isRun): int
    {
        $query = $this->afterLeaving(StaffReview::withTrashed(), 'held_on');
        if (! $isRun) {
            return $query->count();
        }
        DossierEntry::withTrashed()->whereIn('staff_review_id', (clone $query)->select('id'))->update(['staff_review_id' => null]);

        return $query->forceDelete();
    }

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $query
     * @return Builder<T>
     */
    private function afterLeaving(Builder $query, string $column): Builder
    {
        $limit = $this->before((int) config('staffing.retention.dossier_years'));
        $current = StaffingPlan::query()->whereIn('school_year_id', SchoolYear::query()->where('ends_on', '>=', $limit)->select('id'));

        return $query->where($column, '<', $limit)->whereNotIn('user_id', StaffMember::withTrashed()->whereIn('staffing_plan_id', $current->select('id'))->select('user_id'));
    }

    /** Ganze Planungen: abhängige Tabellen zuerst; Unterlisten löscht die Datenbank mit. */
    private function plans(bool $isRun): int
    {
        $plans = StaffingPlan::query()->whereIn('school_year_id', $this->yearsBefore('plan_years'))->get();
        if ($isRun) {
            foreach ($plans as $plan) {
                $members = StaffMember::withTrashed()->where('staffing_plan_id', $plan->id)->select('id');
                Absence::withTrashed()->where(fn ($query) => $query->whereIn('staff_member_id', $members)->orWhereIn('substitute_id', $members))->forceDelete();
                Release::query()->whereIn('staff_member_id', $members)->delete();
                MidYearChange::withTrashed()->where('staffing_plan_id', $plan->id)->forceDelete();
                Assignment::withTrashed()->where('staffing_plan_id', $plan->id)->forceDelete();
                JobDuty::withTrashed()->where('staffing_plan_id', $plan->id)->forceDelete();
                SchoolClass::withTrashed()->where('staffing_plan_id', $plan->id)->forceDelete();
                PlanResource::query()->where('staffing_plan_id', $plan->id)->delete();
                CareOffering::query()->where('staffing_plan_id', $plan->id)->delete();
                $plan->coordinations()->delete();
                StaffMember::withTrashed()->where('staffing_plan_id', $plan->id)->forceDelete();
                DB::table('planning_events')->where('staffing_plan_id', $plan->id)->delete();
                $plan->delete();
            }
            Deadline::query()->whereIn('school_year_id', $this->yearsBefore('plan_years'))->delete();
        }

        return $plans->count();
    }

    /** Papierkorb: nur was nirgends mehr gebraucht wird; der Rest folgt beim nächsten Lauf. */
    private function trash(bool $isRun): int
    {
        $limit = now()->subDays((int) config('staffing.retention.trash_days'));
        $count = 0;
        foreach (['absences', 'mid-year-changes', 'dossier-entries', 'staff-reviews', 'assignments', 'job-duties', 'classes', 'staff-members'] as $slug) {
            foreach (Definitions::get($slug)->model::query()->withoutGlobalScope(SoftDeletingScope::class)->whereNotNull('deleted_at')->where('deleted_at', '<', $limit)->get() as $row) {
                $count += $isRun ? $this->deleteUnlessUsed($row) : 1;
            }
        }

        return $count;
    }

    /**
     * Personen, die in keiner Planung und keinem Dossier mehr vorkommen: ohne Konto oder mit gesperrtem Konto. Aktive
     * Konten sperrt zuerst die Administration.
     */
    private function people(bool $isRun): int
    {
        $limit = now()->subDays((int) config('staffing.retention.trash_days'));
        $people = User::query()->where('updated_at', '<', $limit)->where(fn ($query) => $query->whereNull('email')->orWhereNotNull('disabled_at'))
            ->whereNotIn('id', StaffMember::withTrashed()->select('user_id'))
            ->whereNotIn('id', DossierEntry::withTrashed()->select('user_id'))
            ->whereNotIn('id', StaffReview::withTrashed()->select('user_id'))->get();
        $count = 0;
        foreach ($people as $person) {
            $count += $isRun ? $this->deleteUnlessUsed($person) : 1;
        }

        return $count;
    }

    /** Verweist noch etwas auf die Zeile, bleibt sie bis zum nächsten Lauf; die Ausgabe nennt die Zahl. */
    private function deleteUnlessUsed(Model $row): int
    {
        try {
            DB::transaction(function () use ($row): void {
                if ($row instanceof StaffMember) {
                    // Gelöscht wird nur ohne gültige Freigabe (RecordWriter::refuseInUse); frühere hielten sie sonst zurück
                    Release::query()->where('staff_member_id', $row->id)->delete();
                }
                $row->forceDelete();
            });

            return 1;
        } catch (QueryException) {
            $this->postponed++;

            return 0;
        }
    }

    /** @return list<string> Schuljahre, deren Ende vor der Frist liegt */
    private function yearsBefore(string $key): array
    {
        return array_values(SchoolYear::query()->where('ends_on', '<', $this->before((int) config("staffing.retention.{$key}")))->pluck('id')->all());
    }

    private function before(int $years): string
    {
        return now()->subYears(max(1, $years))->format('Y-m-d');
    }

    /** Kopien der SQLite-Datei (docker/entrypoint.sh) enthalten auch schon Gelöschtes, darum gilt für sie eine kurze Frist. */
    private function backups(bool $isRun): int
    {
        $limit = now()->subDays((int) config('staffing.retention.backup_days'))->getTimestamp();
        $old = array_filter(File::glob(storage_path('app/backups/vor-start-*.sqlite')), fn (string $file): bool => File::lastModified($file) < $limit);
        if ($isRun) {
            File::delete($old);
        }

        return count($old);
    }
}
