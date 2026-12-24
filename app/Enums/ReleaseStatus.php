<?php

namespace App\Enums;

/** Stand einer Freigabe. */
enum ReleaseStatus: string implements Selectable
{
    use HasOptions;

    case Released = 'released';
    case Employed = 'employed';
    case Superseded = 'superseded';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Released => 'Freigegeben',
            self::Employed => 'Angestellt',
            self::Superseded => 'Ersetzt',
            self::Withdrawn => 'Zurückgezogen',
        };
    }
}
