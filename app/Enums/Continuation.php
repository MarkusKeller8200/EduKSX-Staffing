<?php

namespace App\Enums;

/** Weiterbeschäftigung. */
enum Continuation: string implements Selectable
{
    use HasOptions;

    case Yes = 'yes';
    case No = 'no';
    case Open = 'open';

    public function label(): string
    {
        return match ($this) {
            self::Yes => 'Ja',
            self::No => 'Nein',
            self::Open => 'Offen',
        };
    }
}
