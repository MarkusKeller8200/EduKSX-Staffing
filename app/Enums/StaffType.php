<?php

namespace App\Enums;

/** Art der Person in der Planung. */
enum StaffType: string implements Selectable
{
    use HasOptions;

    case Teacher = 'teacher';
    case SpecialNeedsTeacher = 'special_needs_teacher';
    case GslTeacher = 'gsl_teacher';
    case Therapist = 'therapist';
    case Principal = 'principal';
    case Assistant = 'assistant';
    case Carer = 'carer';
    case Administration = 'administration';
    case Substitute = 'substitute';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Teacher => 'Lehrperson',
            self::SpecialNeedsTeacher => 'Schulische Heilpädagogik',
            self::GslTeacher => 'Lehrperson DaZ',
            self::Therapist => 'Therapie',
            self::Principal => 'Schulleitung',
            self::Assistant => 'Klassenassistenz',
            self::Carer => 'Betreuung',
            self::Administration => 'Verwaltung',
            self::Substitute => 'Stellvertretungspool',
            self::Other => 'Weitere',
        };
    }
}
