<?php

namespace App\Enums;

use BackedEnum;

/** Auswahl mit deutscher Bezeichnung je Wert; gemeinsame Grundlage für Regeln, API-Beschreibung und Formulare. */
interface Selectable extends BackedEnum
{
    public function label(): string;

    /** @return list<array{value: string, label: string}> */
    public static function options(): array;
}
