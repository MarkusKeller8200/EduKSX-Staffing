<?php

namespace App\Enums;

/** Stand einer Pensenumfrage. */
enum SurveyStatus: string implements Selectable
{
    use HasOptions;

    case Invited = 'invited';
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Applied = 'applied';

    public function label(): string
    {
        return match ($this) {
            self::Invited => 'Eingeladen',
            self::InProgress => 'In Bearbeitung',
            self::Submitted => 'Eingereicht',
            self::Applied => 'Übernommen',
        };
    }
}
