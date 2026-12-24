<?php

namespace App\Enums;

/** Entscheid zu einer Bestellung (KONZEPT-SHOP Kapitel 5). */
enum Decision: string
{
    case Approved = 'approved';
    case Returned = 'returned';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Approved => 'Freigegeben',
            self::Returned => 'Rückfrage',
            self::Rejected => 'Abgelehnt',
        };
    }
}
