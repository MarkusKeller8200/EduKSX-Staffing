<?php

namespace App\Enums;

/** Stand einer Mutation. */
enum ChangeStatus: string implements Selectable
{
    use HasOptions;

    case Recorded = 'recorded';
    case Requested = 'requested';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Recorded => 'Erfasst',
            self::Requested => 'Beantragt',
            self::Approved => 'Bewilligt',
            self::Rejected => 'Abgelehnt',
        };
    }
}
