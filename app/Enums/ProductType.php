<?php

namespace App\Enums;

/** Art eines Artikels; Lehrmittel kommen mit #22 dazu, sobald EduKSX-Architektur sie dem Modul zuweist. */
enum ProductType: string
{
    case Hardware = 'hardware';
    case Software = 'software';
    case Accessory = 'accessory';

    public function label(): string
    {
        return match ($this) {
            self::Hardware => 'Hardware',
            self::Software => 'Software',
            self::Accessory => 'Zubehör',
        };
    }
}
