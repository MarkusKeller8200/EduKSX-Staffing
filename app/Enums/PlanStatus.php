<?php

namespace App\Enums;

/** Stand des Stellenplans gegenüber dem Kanton. */
enum PlanStatus: string implements Selectable
{
    use HasOptions;

    case Planning = 'planning';
    case Reported = 'reported';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Planning => 'In Planung',
            self::Reported => 'Gemeldet',
            self::Approved => 'Bewilligt',
        };
    }
}
