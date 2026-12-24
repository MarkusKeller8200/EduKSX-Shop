<?php

namespace App\Enums;

/** Zustand einer Bestellung (KONZEPT-SHOP Kapitel 2); Freigabe und Einkauf ergänzen die weiteren. */
enum OrderStatus: string
{
    case Draft = 'draft';
    case Completing = 'completing';
    case Submitted = 'submitted';
    case Returned = 'returned';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Entwurf',
            self::Completing => 'Beim Einkauf',
            self::Submitted => 'Wartet auf Freigabe',
            self::Returned => 'Rückfrage',
            self::Withdrawn => 'Zurückgezogen',
        };
    }

    /** Positionen und Angaben ändert nur, wer bestellt, und nur bis zum Einreichen. */
    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Returned;
    }

    public function isWithdrawable(): bool
    {
        return in_array($this, [self::Completing, self::Submitted, self::Returned], true);
    }
}
