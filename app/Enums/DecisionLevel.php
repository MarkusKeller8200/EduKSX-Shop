<?php

namespace App\Enums;

/** Wer entschieden hat: der Einkauf beim Ergänzen eines freien Wunschs oder eine der beiden Stufen der Freigabe. */
enum DecisionLevel: string
{
    case Completing = 'completing';
    case First = 'first';
    case Second = 'second';

    public function label(): string
    {
        return match ($this) {
            self::Completing => 'Einkauf',
            self::First => 'Erste Freigabe',
            self::Second => 'Zweite Freigabe',
        };
    }
}
