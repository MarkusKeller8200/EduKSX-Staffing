<?php

namespace App\Enums;

/** Finanzierung von Stellvertretungen und Mutationen. */
enum Funding: string implements Selectable
{
    use HasOptions;

    case ShortTerm = 'short_term';
    case DesignPool = 'design_pool';
    case PositionPool = 'position_pool';
    case Municipal = 'municipal';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::ShortTerm => 'Kurzvikariat (ausserhalb Berufsauftrag)',
            self::DesignPool => 'Gestaltungspool',
            self::PositionPool => 'Stellenpool',
            self::Municipal => 'Kommunal',
            self::Other => 'Andere',
        };
    }
}
