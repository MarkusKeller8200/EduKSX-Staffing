<?php

namespace App\Planning;

/** Zahlen in Schweizer Schreibweise: 1'890 oder 24.5, ohne überflüssige Nullen. */
final class Number
{
    public static function format(float $value, int $decimals = 1): string
    {
        $text = number_format($value, $decimals, '.', "'");

        return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
    }
}
