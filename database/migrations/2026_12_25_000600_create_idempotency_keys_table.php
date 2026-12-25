<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Schlüssel der API gegen doppelte Bestellungen (API-Standard B3); nach 24 Stunden gelöscht. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idempotency_keys', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->uuid('user_id');
            $t->string('operation', 100);
            $t->uuid('key');
            $t->string('fingerprint', 64);
            $t->uuid('order_id');
            $t->jsonb('response')->nullable();
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unique(['organization_id', 'user_id', 'operation', 'key']);
            $t->index(['organization_id', 'order_id']);
            $t->index('created_at');
            $t->foreign(['organization_id', 'user_id'])->references(['organization_id', 'id'])->on('users')->cascadeOnDelete();
            $t->foreign(['organization_id', 'order_id'])->references(['organization_id', 'id'])->on('orders')->cascadeOnDelete();
        });
        StrictSchema::harden('idempotency_keys', ['idempotency_keys_fingerprint_check' => 'length("fingerprint") = 64']);
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
    }
};
