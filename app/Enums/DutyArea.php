<?php

namespace App\Enums;

/** Tätigkeitsbereich des Berufsauftrags. */
enum DutyArea: string implements Selectable
{
    use HasOptions;

    case School = 'school';
    case Collaboration = 'collaboration';
    case Training = 'training';
    case Flex = 'flex';

    public function label(): string
    {
        return match ($this) {
            self::School => 'Schule',
            self::Collaboration => 'Zusammenarbeit',
            self::Training => 'Weiterbildung',
            self::Flex => 'Flex (nicht zugewiesene Zeit)',
        };
    }
}
