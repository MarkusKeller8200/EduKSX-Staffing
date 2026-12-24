<?php

namespace App\Enums;

/** Wunsch zur Klassenlehrperson. */
enum ClassTeacherWish: string implements Selectable
{
    use HasOptions;

    case Yes = 'yes';
    case No = 'no';
    case Any = 'any';

    public function label(): string
    {
        return match ($this) {
            self::Yes => 'Ja',
            self::No => 'Nein',
            self::Any => 'Egal',
        };
    }
}
