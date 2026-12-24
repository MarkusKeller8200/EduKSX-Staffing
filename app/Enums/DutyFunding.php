<?php

namespace App\Enums;

/** Herkunft der Stunden eines Gefässes. */
enum DutyFunding: string implements Selectable
{
    use HasOptions;

    case Allowance = 'allowance';
    case Additional = 'additional';

    public function label(): string
    {
        return match ($this) {
            self::Allowance => 'aus Pauschale',
            self::Additional => 'zusätzlich',
        };
    }
}
