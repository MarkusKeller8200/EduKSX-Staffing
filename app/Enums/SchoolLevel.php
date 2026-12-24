<?php

namespace App\Enums;

/** Schulstufe. */
enum SchoolLevel: string implements Selectable
{
    use HasOptions;

    case Kindergarten = 'kindergarten';
    case Primary = 'primary';
    case Secondary = 'secondary';

    public function label(): string
    {
        return match ($this) {
            self::Kindergarten => 'Kindergarten',
            self::Primary => 'Primarstufe',
            self::Secondary => 'Sekundarstufe',
        };
    }
}
