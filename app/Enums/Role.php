<?php

namespace App\Enums;

/** Rolle eines Kontos; Fachrollen legt das Konzept shop fest (#7). */
enum Role: string
{
    case Reader = 'reader';
    case Editor = 'editor';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Reader => 'Lesen',
            self::Editor => 'Bearbeiten',
            self::Admin => 'Administration',
        };
    }
}
