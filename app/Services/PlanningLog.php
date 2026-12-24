<?php

namespace App\Services;

use App\Models\StaffMember;
use App\Support\CurrentUser;
use App\Support\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Verlauf der Planung (ST-F5): unveränderlich, ohne Namen; die Anzeige ergänzt sie aus den Kennungen. */
final class PlanningLog
{
    public static function add(string $planId, string $type, string $text, ?StaffMember $member = null): void
    {
        DB::table('planning_events')->insert([
            'event_id' => (string) Str::uuid7(),
            'organization_id' => Organization::id(),
            'staffing_plan_id' => $planId,
            'staff_member_id' => $member?->id,
            'actor_id' => CurrentUser::id(),
            'event_type' => $type,
            'text' => $text,
            'occurred_at' => CarbonImmutable::now(),
        ]);
    }

    /** @return Collection<int, \stdClass> neueste zuerst */
    public static function latest(string $planId, int $limit = 100): Collection
    {
        return DB::table('planning_events')->where('organization_id', Organization::id())->where('staffing_plan_id', $planId)
            ->orderByDesc('id')->limit($limit)->get(['event_id', 'staff_member_id', 'actor_id', 'event_type', 'text', 'occurred_at']);
    }
}
