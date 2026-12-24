<?php

namespace App\Enums;

/** Grund eines Ausfalls, nur als Kategorie, nie eine Diagnose. */
enum AbsenceReason: string implements Selectable
{
    use HasOptions;

    case Illness = 'illness';
    case Accident = 'accident';
    case Training = 'training';
    case Maternity = 'maternity';
    case Leave = 'leave';
    case MilitaryService = 'military_service';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Illness => 'Krankheit',
            self::Accident => 'Unfall',
            self::Training => 'Weiterbildung',
            self::Maternity => 'Mutterschaft',
            self::Leave => 'Urlaub',
            self::MilitaryService => 'Militär, Zivildienst',
            self::Other => 'Andere',
        };
    }
}
