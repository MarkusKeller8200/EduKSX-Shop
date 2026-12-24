<?php

namespace App\Enums;

/** Art des MWST-Satzes. Die Prozente stehen mit ihrer Gültigkeit in der Tabelle vat_rates (SH13). */
enum VatCode: string
{
    case Standard = 'standard';
    case Reduced = 'reduced';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Normalsatz',
            self::Reduced => 'Reduzierter Satz',
        };
    }
}
