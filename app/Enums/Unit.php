<?php

namespace App\Enums;

/** Einheit von Budget und Zuteilung. */
enum Unit: string implements Selectable
{
    use HasOptions;

    case WeeklyLessons = 'weekly_lessons';
    case Percent = 'percent';
    case WeeklyHours = 'weekly_hours';
    case Hours = 'hours';
    case Fte = 'fte';

    public function label(): string
    {
        return match ($this) {
            self::WeeklyLessons => 'WL',
            self::Percent => '%',
            self::WeeklyHours => 'WStd',
            self::Hours => 'h',
            self::Fte => 'VZE',
        };
    }
}
