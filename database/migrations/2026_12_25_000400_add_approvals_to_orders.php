<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/* Freigabe (KONZEPT-SHOP Kapitel 2 und 3): neue Zustände, Runde und Beginn der Wartezeit. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->integer('round')->default(1);
            $t->timestampTz('awaiting_since')->nullable();
        });
        Schema::table('order_decisions', fn (Blueprint $t) => $t->integer('round')->default(1));
        DB::table('orders')->where('status', 'submitted')->update(['awaiting_since' => DB::raw('"submitted_at"')]);
        StrictSchema::replaceChecks('orders', ['orders_status_check' => '"status" in (\'draft\', \'completing\', \'submitted\', \'returned\', \'withdrawn\', \'rejected\', \'approved\')']);
    }

    public function down(): void
    {
        // die Zustände gibt es davor nicht: Freigegebenes wartet wieder, Abgelehntes ist beendet
        DB::table('orders')->where('status', 'approved')->update(['status' => 'submitted']);
        DB::table('orders')->where('status', 'rejected')->update(['status' => 'withdrawn']);
        StrictSchema::replaceChecks('orders', ['orders_status_check' => '"status" in (\'draft\', \'completing\', \'submitted\', \'returned\', \'withdrawn\')']);
        Schema::table('order_decisions', fn (Blueprint $t) => $t->dropColumn('round'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['round', 'awaiting_since']));
    }
};
