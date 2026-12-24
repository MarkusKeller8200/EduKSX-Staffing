<?php

namespace App\Enums;

/** Rolle eines Kontos (KONZEPT-ROLLEN RO1). Welche Schulen jemand sieht, steht in SchoolAssignment. */
enum Role: string implements Selectable
{
    use HasOptions;

    case Reader = 'reader';
    case CareLead = 'care_lead';
    case Principal = 'principal';
    case SchoolOffice = 'school_office';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Reader => 'Mitarbeitende',
            self::CareLead => 'Leitung Tagesstrukturen',
            self::Principal => 'Schulleitung',
            self::SchoolOffice => 'Schulverwaltung',
            self::Admin => 'Administration',
        };
    }

    /** Sieht nur zugewiesene Schulen. */
    public function needsSchool(): bool
    {
        return $this === self::Principal || $this === self::CareLead;
    }
}
