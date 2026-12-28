<?php

use App\Services\AccountNotices;
use App\Services\PlannerDeadlines;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

// Fristen (STF-P-06) nachts, ausserhalb der üblichen Arbeitszeit
Schedule::command('staffing:loeschfristen --ausfuehren')->dailyAt('02:30')->withoutOverlapping()->onOneServer()
    ->onFailure(fn () => Log::error('staffing.retention.failed'));
Schedule::command('staffing:fristen-melden')->dailyAt('03:15')->withoutOverlapping()->onOneServer();
// Meldungen an EduKSX-Planner und E-Mails zum Konto; einen eigenen Dienst für die Warteschlange braucht es dafür nicht
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping(5)->onOneServer()->when(fn (): bool => PlannerDeadlines::isEnabled() || AccountNotices::sendsMail());
Schedule::command('queue:prune-failed --hours=720')->dailyAt('02:45');
