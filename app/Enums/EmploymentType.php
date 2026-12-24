<?php

namespace App\Enums;

/** Anstellungsträger. */
enum EmploymentType: string implements Selectable
{
    use HasOptions;

    case Cantonal = 'cantonal';
    case Municipal = 'municipal';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cantonal => 'Kantonal',
            self::Municipal => 'Kommunal',
            self::Other => 'Weitere',
        };
    }
}
