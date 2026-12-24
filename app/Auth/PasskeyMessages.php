<?php

namespace App\Auth;

use EduKSX\Core\Auth\PasskeyFailed;
use Illuminate\Validation\ValidationException;

/** Meldungen zu Passkeys. Die Gründe stehen im Sicherheitsprotokoll; ob es ein Konto gibt, verrät keine Meldung. */
final class PasskeyMessages
{
    private const TEXTS = [
        'already_registered' => 'Dieser Passkey ist schon eingerichtet.',
        'no_challenge' => 'Die Anfrage ist abgelaufen. Bitte nochmals versuchen.',
        'label' => 'Bitte eine Bezeichnung mit höchstens 40 Zeichen angeben.',
        'user_verification' => 'Das Gerät hat Sie nicht bestätigt (PIN, Fingerabdruck oder Gesicht).',
    ];

    /**
     * @template T
     *
     * @param  \Closure(): T  $step
     * @return T
     */
    public static function attempt(\Closure $step): mixed
    {
        try {
            return $step();
        } catch (PasskeyFailed $failure) {
            throw ValidationException::withMessages(['passkey' => self::TEXTS[$failure->reason] ?? 'Der Passkey wurde nicht erkannt.']);
        }
    }
}
