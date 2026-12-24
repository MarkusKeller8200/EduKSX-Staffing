<?php

namespace App\Enums;

/** Stand eines Gesprächs. */
enum ReviewStatus: string implements Selectable
{
    use HasOptions;

    case Planned = 'planned';
    case FormPrepared = 'form_prepared';
    case Held = 'held';
    case Documented = 'documented';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Geplant',
            self::FormPrepared => 'Formular vorbereitet',
            self::Held => 'Durchgeführt',
            self::Documented => 'Dokumentiert',
        };
    }
}
