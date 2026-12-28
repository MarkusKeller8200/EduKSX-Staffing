<?php

namespace App\Console\Commands;

use App\Auth\SecondFactor;
use App\Models\User;
use App\Services\AccountNotices;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Data\Actor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ResetTwoFactor extends Command
{
    protected $signature = 'staffing:zweiten-faktor-zuruecksetzen {email} {--force : ohne Rückfrage}';

    protected $description = 'Zweiten Faktor eines Kontos zurücksetzen, z. B. nach dem Verlust des Handys';

    public function handle(): int
    {
        $user = User::query()->where('email', Str::lower(trim((string) $this->argument('email'))))->first();
        if ($user === null) {
            $this->components->error('Kein Konto mit dieser Adresse.');

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->components->confirm('Identität geprüft und zweiten Faktor wirklich zurücksetzen?')) {
            return self::FAILURE;
        }
        SecondFactor::reset($user);
        DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        LocalLogin::log('mfa.reset', $user->organization_id, Actor::console(), ['user_id' => $user->id]);
        AccountNotices::mail($user->email);
        $this->components->info('Zurückgesetzt. Die Person richtet ihn bei der nächsten Anmeldung neu ein.');

        return self::SUCCESS;
    }
}
