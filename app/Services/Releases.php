<?php

namespace App\Services;

use App\Enums\ReleaseStatus;
use App\Models\Release;
use App\Models\StaffingPlan;
use App\Models\StaffMember;
use App\Planning\Calculator;
use App\Planning\PlanLoader;
use App\Support\CurrentUser;
use App\Support\Outbox;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Freigaben (ST-F1 bis F6): Die Schulleitung friert das Pensum einer Person ein, die Schulverwaltung stellt an. Jede
 * spätere Abweichung der Planung wird erkannt, angezeigt und genau einmal gemeldet.
 *
 * @phpstan-type Comparison array{is_changed: bool, released: array<string, mixed>, current: array<string, mixed>, added: list<string>, removed: list<string>}
 */
final class Releases
{
    /** @return Builder<Release> geltende Freigaben einer Planung */
    public static function active(StaffingPlan $plan): Builder
    {
        return Release::query()->whereIn('status', [ReleaseStatus::Released->value, ReleaseStatus::Employed->value])
            ->whereIn('staff_member_id', StaffMember::query()->where('staffing_plan_id', $plan->id)->select('id'));
    }

    /**
     * Pensen freigeben; eine schon geltende Freigabe wird ersetzt. Ohne Änderung bleibt sie bestehen.
     *
     * @param  list<string>  $memberIds
     * @return Collection<int, Release> neue Freigaben
     */
    public static function release(StaffingPlan $plan, array $memberIds, ?string $remark = null): Collection
    {
        return DB::transaction(function () use ($plan, $memberIds, $remark): Collection {
            $calculator = PlanLoader::calculator($plan);
            $active = self::active($plan)->lockForUpdate()->get()->keyBy('staff_member_id');
            $created = new Collection;
            foreach (StaffMember::query()->where('staffing_plan_id', $plan->id)->whereIn('id', $memberIds)->orderBy('id')->get() as $member) {
                $snapshot = $calculator->snapshot($member->id);
                $previous = $active->get($member->id);
                if ($previous !== null) {
                    if (! self::compare($previous, $snapshot)['is_changed']) {
                        continue;
                    }
                    $previous->update(['status' => ReleaseStatus::Superseded]);
                }
                $release = Release::query()->create(['staff_member_id' => $member->id, 'status' => ReleaseStatus::Released, 'snapshot' => $snapshot, 'released_at' => now(), 'released_by_id' => CurrentUser::require()->id, 'remark' => $remark]);
                PlanningLog::add($plan->id, 'release.created', $previous !== null ? 'Pensum nach Änderung neu freigegeben' : 'Pensum freigegeben', $member);
                self::emit('staffing.release.created', $release, $plan);
                $created->push($release);
            }

            return $created;
        });
    }

    public static function withdraw(Release $release): Release
    {
        return DB::transaction(function () use ($release): Release {
            if ($release->status !== ReleaseStatus::Released) {
                throw new ProblemException(409, 'release_not_open', 'Nur eine noch nicht angestellte Freigabe lässt sich zurückziehen.');
            }
            $release->update(['status' => ReleaseStatus::Withdrawn]);
            PlanningLog::add($release->staffMember->staffing_plan_id, 'release.withdrawn', 'Freigabe zurückgezogen', $release->staffMember);

            return $release;
        });
    }

    /** Anstellung als erledigt melden (ST-F6). */
    public static function employ(Release $release, ?string $note): Release
    {
        return DB::transaction(function () use ($release, $note): Release {
            if ($release->status !== ReleaseStatus::Released) {
                throw new ProblemException(409, 'release_not_open', 'Diese Freigabe ist nicht offen.');
            }
            $release->update(['status' => ReleaseStatus::Employed, 'employed_at' => now(), 'employed_by_id' => CurrentUser::require()->id, 'administration_note' => $note]);
            $member = $release->staffMember;
            PlanningLog::add($member->staffing_plan_id, 'release.employed', 'Anstellung erledigt', $member);
            self::emit('staffing.release.employed', $release, $member->staffingPlan);

            return $release;
        });
    }

    /** Hinweis auf eine Änderung nach der Freigabe quittieren (ST-F6). */
    public static function acknowledge(Release $release): Release
    {
        if ($release->changed_at === null || $release->acknowledged_at !== null) {
            throw new ProblemException(409, 'nothing_to_acknowledge', 'Es gibt keine offene Änderung.');
        }

        return DB::transaction(function () use ($release): Release {
            $release->update(['acknowledged_at' => now()]);
            PlanningLog::add($release->staffMember->staffing_plan_id, 'release.acknowledged', 'Änderung quittiert', $release->staffMember);

            return $release;
        });
    }

    /**
     * Nach jeder Änderung der Planung: Weicht ein Pensum neu oder anders als zuletzt gemeldet vom freigegebenen Stand
     * ab, erscheint es bei der Schulverwaltung und als Ereignis (STF-P-04). Stimmt es wieder, verschwindet der Hinweis.
     */
    public static function detectChanges(StaffingPlan $plan): void
    {
        $releases = self::active($plan)->with('staffMember')->get();
        if ($releases->isEmpty()) {
            return;
        }
        $calculator = PlanLoader::calculator($plan);
        foreach ($releases as $release) {
            $current = isset($calculator->data->people[$release->staff_member_id]) ? $calculator->snapshot($release->staff_member_id) : ['lessons' => 0, 'hours' => 0, 'workload_percent' => 0, 'resources' => [], 'items' => []];
            if (! self::compare($release, $current)['is_changed']) {
                if ($release->changed_at !== null) {
                    $release->update(['changed_at' => null, 'acknowledged_at' => null, 'changed_fingerprint' => null]);
                }

                continue;
            }
            $fingerprint = hash('sha256', (string) json_encode([$current['lessons'], $current['hours'], $current['items']], JSON_THROW_ON_ERROR));
            if ($release->changed_fingerprint === $fingerprint) {
                continue;
            }
            $isFirst = $release->changed_at === null || $release->acknowledged_at !== null;
            $release->update(['changed_at' => $isFirst ? now() : $release->changed_at, 'acknowledged_at' => null, 'changed_fingerprint' => $fingerprint]);
            if ($isFirst) {
                PlanningLog::add($plan->id, 'release.changed', 'Planung nach der Freigabe geändert', $release->staffMember);
                self::emit('staffing.release.changed', $release, $plan);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $current
     * @return Comparison
     */
    public static function compare(Release $release, array $current): array
    {
        /** @var array{lessons: float, hours: int, workload_percent: float, resources: array<string, float>, items: list<string>} $released */
        $released = $release->snapshot;

        /** @var array{lessons: float, hours: int, workload_percent: float, resources: array<string, float>, items: list<string>} $current */
        return Calculator::compare($released, $current);
    }

    private static function emit(string $type, Release $release, StaffingPlan $plan): void
    {
        Outbox::add($type, ['release_id' => $release->id, 'staff_member_id' => $release->staff_member_id, 'staffing_plan_id' => $plan->id]);
    }
}
