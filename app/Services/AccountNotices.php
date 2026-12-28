<?php

namespace App\Services;

use App\Mail\AccountChanged;
use App\Models\User;
use Carbon\CarbonImmutable;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Meldung an die Person, wenn jemand anderes ihr Konto geändert hat (Auflage 12). Sie steht 90 Tage
 * (auch über die Sommerferien) auf der Übersicht und unter «Konto» und lässt sich nicht wegklicken. Dazu kommt eine kurze
 * E-Mail ohne Einzelheiten, sobald ein Mailserver eingerichtet ist: Sie erreicht auch eine ausgesperrte Person.
 */
final class AccountNotices
{
    private const DAYS = 90;

    private const TEXTS = [
        'account.email_changed' => 'Die E-Mail für die Anmeldung wurde geändert.',
        'account.role_changed' => 'Ihre Rolle wurde geändert.',
        'account.schools_changed' => 'Die Schulen, die Sie sehen, wurden geändert.',
        'account.setup_link' => 'Ein Link zum neuen Setzen Ihres Passworts wurde erstellt.',
        'account.enabled' => 'Ihr Konto wurde entsperrt.',
        'mfa.reset' => 'Ihr zweiter Faktor und Ihre Passkeys wurden zurückgesetzt.',
    ];

    /** «failover» weicht auf das Log aus und schriebe dort die Adresse hin. */
    public static function sendsMail(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'failover'], true);
    }

    /** @param  string|null  $email  Adresse vor der Änderung, damit eine neue Adresse die Meldung nicht umleitet */
    public static function mail(?string $email): void
    {
        if ($email !== null && self::sendsMail()) {
            Mail::to($email)->queue(new AccountChanged);
        }
    }

    /** @return list<array{id: string, occurred_at: string, text: string}> neueste zuerst */
    public static function recent(User $user): array
    {
        $events = DB::table(SecurityLog::table())->whereIn('action', array_keys(self::TEXTS))->where('occurred_at', '>=', now()->subDays(self::DAYS))
            ->orderByDesc('occurred_at')->get(['event_id', 'action', 'occurred_at', 'actor_id', 'details'])
            ->filter(fn (\stdClass $event): bool => $event->actor_id !== $user->id && (json_decode((string) $event->details, true)['user_id'] ?? null) === $user->id);

        return array_values($events->map(fn (\stdClass $event): array => [
            'id' => (string) $event->event_id, 'occurred_at' => CarbonImmutable::parse($event->occurred_at, 'UTC')->format('Y-m-d\TH:i:s\Z'), 'text' => self::TEXTS[$event->action],
        ])->all());
    }
}
