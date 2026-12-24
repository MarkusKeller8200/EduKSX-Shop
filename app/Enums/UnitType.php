<?php

namespace App\Enums;

/** Art einer Einheit der Schule; ein Budget gehört zu Schulhaus oder Fachschaft, nie zu einer Klasse (SH3). */
enum UnitType: string
{
    case SchoolHouse = 'school_house';
    case Department = 'department';
    case SchoolClass = 'class';

    public function label(): string
    {
        return match ($this) {
            self::SchoolHouse => 'Schulhaus',
            self::Department => 'Fachschaft',
            self::SchoolClass => 'Klasse',
        };
    }

    public function hasBudget(): bool
    {
        return $this !== self::SchoolClass;
    }
}
