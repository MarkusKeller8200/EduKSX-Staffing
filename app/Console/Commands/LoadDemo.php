<?php

namespace App\Console\Commands;

use App\Demo\DemoData;
use App\Models\User;
use Illuminate\Console\Command;

class LoadDemo extends Command
{
    protected $signature = 'staffing:demo';

    protected $description = 'Erfundene Schule mit Planung laden (nur mit STAFFING_DEMO=true und nie in Produktion)';

    public function handle(): int
    {
        if (! config('staffing.demo') || app()->isProduction()) {
            $this->components->error('Nur mit STAFFING_DEMO=true und ausserhalb der Produktion.');

            return self::FAILURE;
        }
        if (User::query()->exists()) {
            $this->components->info('Es gibt schon Konten; nichts geladen.');

            return self::SUCCESS;
        }
        $this->call('staffing:einrichten');
        DemoData::load();
        DemoData::releases();
        $this->components->info('Demo geladen. Passwort aller Konten: '.DemoData::PASSWORD.' · Schlüssel des zweiten Faktors: '.DemoData::SECRET);
        foreach (User::query()->orderBy('email')->get() as $user) {
            $this->components->twoColumnDetail($user->email, $user->name);
        }

        return self::SUCCESS;
    }
}
