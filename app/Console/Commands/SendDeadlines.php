<?php

namespace App\Console\Commands;

use App\Services\PlannerDeadlines;
use Illuminate\Console\Command;

class SendDeadlines extends Command
{
    protected $signature = 'staffing:fristen-melden';

    protected $description = 'Fristen laufender und künftiger Schuljahre an EduKSX-Planner melden';

    public function handle(): int
    {
        if (! PlannerDeadlines::isEnabled()) {
            $this->components->info('EduKSX-Planner ist nicht angebunden (PLANNER_URL, PLANNER_TOKEN).');

            return self::SUCCESS;
        }
        $this->components->info(PlannerDeadlines::sendAll().' Fristen eingereiht.');

        return self::SUCCESS;
    }
}
