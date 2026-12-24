<?php

namespace App\Enums;

/** Gruppe in «Unterricht und Einsätze». */
enum AssignmentGroup: string implements Selectable
{
    use HasOptions;

    case ClassLesson = 'class_lesson';
    case OtherLesson = 'other_lesson';
    case SpecialNeeds = 'special_needs';
    case Position = 'position';

    public function label(): string
    {
        return match ($this) {
            self::ClassLesson => 'Klassenlektionen',
            self::OtherLesson => 'Weitere Lektionen',
            self::SpecialNeeds => 'Sonderpädagogik',
            self::Position => 'Anstellungen',
        };
    }
}
