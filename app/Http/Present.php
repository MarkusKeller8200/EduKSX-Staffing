<?php

namespace App\Http;

use App\Models\User;
use App\Services\PlanningLog;
use Carbon\CarbonImmutable;

/** Ausgabe für API und Oberfläche, soweit sie nicht aus App\Api\Definitions kommt. */
final class Present
{
    /** @return array<string, mixed> */
    public static function user(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'short_name' => $user->short_name,
            'email' => $user->email,
            'role' => $user->role->value,
            'school_ids' => array_values($user->schoolAssignments->pluck('school_id')->sort()->all()),
            'has_two_factor' => $user->hasTwoFactor(),
            'is_active' => $user->isActive(),
            'last_login_on' => $user->last_login_on !== null ? substr($user->last_login_on, 0, 10) : null,
            'lock_version' => $user->lock_version,
        ];
    }

    /**
     * Verlauf einer Planung mit Namen aus den Kennungen.
     *
     * @param  array<string, string>  $people  staff_members.id → Name
     * @return list<array<string, mixed>>
     */
    public static function planningEvents(string $planId, array $people): array
    {
        $events = PlanningLog::latest($planId);
        $actors = User::query()->inOrganization()->whereIn('id', $events->pluck('actor_id')->filter()->unique())->pluck('name', 'id');

        return array_values($events->map(fn (\stdClass $event): array => [
            'id' => $event->event_id, 'type' => $event->event_type, 'text' => $event->text, 'person' => $people[$event->staff_member_id ?? ''] ?? null, 'actor' => $actors[$event->actor_id ?? ''] ?? null,
            'occurred_at' => CarbonImmutable::parse($event->occurred_at, 'UTC')->format('Y-m-d\TH:i:s\Z'),
        ])->all());
    }
}
