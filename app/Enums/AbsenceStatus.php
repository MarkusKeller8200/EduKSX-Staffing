<?php

namespace App\Enums;

/** Stand einer Stellvertretung (ST-J5). */
enum AbsenceStatus: string implements Selectable
{
    use HasOptions;

    case Recorded = 'recorded';
    case Planned = 'planned';
    case Signed = 'signed';
    case Forwarded = 'forwarded';
    case Reported = 'reported';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Recorded => 'Erfasst',
            self::Planned => 'Geplant',
            self::Signed => 'Unterschrieben',
            self::Forwarded => 'An Schulverwaltung',
            self::Reported => 'An Kanton gemeldet',
            self::Closed => 'Abgeschlossen',
        };
    }
}
