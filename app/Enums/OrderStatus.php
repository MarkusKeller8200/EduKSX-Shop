<?php

namespace App\Enums;

/** Zustand einer Bestellung (KONZEPT-SHOP Kapitel 2). */
enum OrderStatus: string
{
    case Draft = 'draft';
    case Completing = 'completing';
    case Submitted = 'submitted';
    case Returned = 'returned';
    case Withdrawn = 'withdrawn';
    case Rejected = 'rejected';
    case Approved = 'approved';
    case Ordered = 'ordered';
    case PartiallyReceived = 'partially_received';
    case Received = 'received';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Entwurf',
            self::Completing => 'Beim Einkauf',
            self::Submitted => 'Wartet auf Freigabe',
            self::Returned => 'Rückfrage',
            self::Withdrawn => 'Zurückgezogen',
            self::Rejected => 'Abgelehnt',
            self::Approved => 'Freigegeben',
            self::Ordered => 'Bestellt',
            self::PartiallyReceived => 'Teilweise geliefert',
            self::Received => 'Geliefert',
            self::Closed => 'Abgeschlossen',
            self::Cancelled => 'Storniert',
        };
    }

    /** Positionen und Angaben ändert nur, wer bestellt, und nur bis zum Einreichen. */
    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Returned;
    }

    /**
     * Freigegeben und noch nicht abgeschlossen: Der Einkauf arbeitet daran, das Budget ist belastet.
     *
     * @return list<self>
     */
    public static function inPurchasing(): array
    {
        return [self::Approved, self::Ordered, self::PartiallyReceived, self::Received];
    }

    public function isWithdrawable(): bool
    {
        return in_array($this, [self::Completing, self::Submitted, self::Returned], true);
    }
}
