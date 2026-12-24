<?php

namespace App\Enums;

/** Anlass eines Einrichtungslinks (KONZEPT-ANMELDUNG RG4, PP3, PP6). */
enum SetupPurpose: string
{
    case Activation = 'activation';
    case Recovery = 'recovery';
    case Reset = 'reset';

    public function label(): string
    {
        return match ($this) {
            self::Activation => 'Neues Konto',
            self::Recovery => 'Wiederherstellung mit Code',
            self::Reset => 'Zurückgesetzt',
        };
    }
}
