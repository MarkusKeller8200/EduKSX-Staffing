<?php

namespace App\Enums;

/** Auswahlliste für die Oberfläche. */
trait HasOptions
{
    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $case): array => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
