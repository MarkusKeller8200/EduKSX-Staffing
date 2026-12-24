<?php

namespace App\Services;

use App\Support\CurrentUser;
use App\Support\Organization;
use EduKSX\Core\Security\SecurityLog;

/** Einsichtsprotokoll (STF-NF-03): jede Einsicht in Gespräche und Personaldossier, nur mit Kennungen. */
final class DossierLog
{
    /** @param  array<array-key, mixed>  $userIds */
    public static function viewed(string $what, array $userIds): void
    {
        foreach (array_unique(array_filter($userIds, is_string(...))) as $userId) {
            SecurityLog::record('dossier.viewed', Organization::id(), ['user_id' => $userId, 'resource' => $what], null, CurrentUser::actor());
        }
    }

    public static function exported(string $what, int $count): void
    {
        SecurityLog::record('export.created', Organization::id(), ['export' => $what, 'count' => $count], null, CurrentUser::actor());
    }
}
