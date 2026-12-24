<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Abgelaufene Sitzungen (IP-Adresse, Browser) und Zähler gegen zu viele Versuche löschen. Laravel räumt beides nur
 * nebenbei bei Anfragen auf; in den Ferien blieben sie sonst liegen.
 */
final class ExpiredRows
{
    public static function delete(): int
    {
        $now = now()->getTimestamp();

        return DB::table((string) config('session.table'))->where('last_activity', '<', $now - (int) config('session.lifetime') * 60)->delete()
            + DB::table('cache')->where('expiration', '<=', $now)->delete()
            + DB::table('cache_locks')->where('expiration', '<=', $now)->delete();
    }
}
