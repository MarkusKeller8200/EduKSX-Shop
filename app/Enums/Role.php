<?php

namespace App\Enums;

/**
 * Rolle eines Kontos (KONZEPT-SHOP Kapitel 4). «Freigabe» (approver) gehört nicht dazu: Sie folgt aus der Zuständigkeit für
 * ein Budget und wird nicht vergeben.
 */
enum Role: string
{
    case Reader = 'reader';
    case Editor = 'editor';
    case Finance = 'finance';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Reader => 'Lesen',
            self::Editor => 'Bearbeiten',
            self::Finance => 'Finanzen',
            self::Admin => 'Administration',
        };
    }
}
