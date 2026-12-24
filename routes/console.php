<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

// Fristen (STF-P-06) nachts, ausserhalb der üblichen Arbeitszeit
Schedule::command('staffing:loeschfristen --ausfuehren')->dailyAt('02:30')->withoutOverlapping()->onOneServer()
    ->onFailure(fn () => Log::error('staffing.retention.failed'));
Schedule::command('queue:prune-failed --hours=720')->dailyAt('02:45');
