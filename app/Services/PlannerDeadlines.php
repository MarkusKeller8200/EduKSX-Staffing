<?php

namespace App\Services;

use App\Jobs\SendDeadline;
use App\Models\Deadline;
use App\Models\SchoolYear;

/**
 * Fristen als Termine in EduKSX-Planner (STF-F-22). Gemeldet werden Datum, Titel und Stand, keine Namen. Ohne Adresse und
 * Token (config/staffing.php) geschieht nichts.
 */
final class PlannerDeadlines
{
    public static function isEnabled(): bool
    {
        return (string) config('staffing.planner.url') !== '' && (string) config('staffing.planner.token') !== '';
    }

    public static function changed(Deadline $deadline): void
    {
        if (self::isEnabled()) {
            SendDeadline::dispatch($deadline->id)->afterCommit();
        }
    }

    /** Alle Fristen laufender und künftiger Schuljahre nochmals melden; gleicht Ausfälle aus. */
    public static function sendAll(): int
    {
        if (! self::isEnabled()) {
            return 0;
        }
        $years = SchoolYear::query()->where('ends_on', '>=', now((string) config('staffing.timezone'))->format('Y-m-d'))->select('id');
        $ids = Deadline::query()->whereIn('school_year_id', $years)->pluck('id');
        $ids->each(fn (string $id) => SendDeadline::dispatch($id));

        return $ids->count();
    }
}
