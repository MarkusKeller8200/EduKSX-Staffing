<?php

namespace App\Enums;

/** Verteilregel eines Gefässes. */
enum DutyRule: string implements Selectable
{
    use HasOptions;

    case Fixed = 'fixed';
    case Linear = 'linear';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'fix',
            self::Linear => 'linear nach Wochenlektionen',
        };
    }
}
