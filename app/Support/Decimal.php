<?php

namespace App\Support;

/** Beträge und Prozente als ganze Zahl in Hundertsteln (DB-Standard: keine Fliesskommazahlen für Geld). */
final class Decimal
{
    /** «CHF 1'299.90», «12,5» oder «20.–» in Hundertstel; null, wenn der Text keine eindeutige Zahl ist. */
    public static function toHundredths(string $text): ?int
    {
        $number = (string) preg_replace(['/^CHF/iu', "/['’\\s\\x{00A0}\\x{202F}]/u", '/[.,][-–—]+$/u'], '', trim($text));
        if (preg_match('/^(\d{1,9})(?:[.,](\d+))?$/', $number, $match) !== 1) {
            return null;
        }
        $fraction = $match[2] ?? '';
        if (strlen($fraction) > 2) {
            // Excel speichert 19.9 zum Teil als 19.899999999999999; echte dritte Stellen sind ein Fehler
            $value = (float) "{$match[1]}.{$fraction}";

            return abs(round($value, 2) - $value) < 1e-6 ? (int) round($value * 100) : null;
        }

        return (int) $match[1] * 100 + (int) str_pad($fraction, 2, '0');
    }

    public static function fromHundredths(int $value): string
    {
        return number_format($value / 100, 2, '.', '');
    }
}
