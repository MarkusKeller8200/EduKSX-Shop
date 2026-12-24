<?php

namespace App\Enums;

/** Stufe der Freigabe (SH2, SH7). */
enum ApprovalLevel: string
{
    case First = 'first';
    case Second = 'second';

    public function label(): string
    {
        return match ($this) {
            self::First => 'Erste Freigabe',
            self::Second => 'Zweite Freigabe',
        };
    }
}
