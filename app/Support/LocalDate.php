<?php

namespace App\Support;

/** Kalendertag nach der Ortszeit der Schule (config/shop.php); gespeichert wird sonst in UTC. */
final class LocalDate
{
    public static function today(): string
    {
        return now((string) config('shop.timezone'))->toDateString();
    }
}
