<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Organisation und lokale Konten. Personen und Konten führen später Connect und Ident; bis dahin hält das Modul die
| Stammdaten befristet selbst, mit platform_id (EduKSX-Architektur, MODULE-UEBERSICHT).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name', 120);
            $t->uuid('platform_id')->nullable()->unique();
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
        });
        StrictSchema::harden('organizations', [
            'organizations_name_check' => 'length("name") between 1 and 120',
        ]);

        Schema::create('users', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->uuid('platform_id')->nullable();
            $t->string('name', 120);
            $t->string('email', 254)->unique();
            $t->string('password', 255)->nullable();
            $t->string('role', 20);
            $t->text('recovery_codes')->nullable();
            $t->date('last_login_on')->nullable();
            $t->timestampTz('disabled_at')->nullable();
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->index(['organization_id', 'name']);
            $t->unique(['organization_id', 'platform_id']);
        });
        StrictSchema::harden('users', [
            'users_role_check' => '"role" in (\'reader\', \'editor\', \'admin\')',
            'users_name_check' => 'length("name") between 1 and 120',
            'users_email_check' => 'length("email") between 3 and 254',
        ]);

        // Einrichtungslink (RG4, PP6): nur Hashes, ein offener Link je Konto
        Schema::create('account_setups', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('purpose', 20);
            $t->string('token_hash', 64)->unique();
            $t->string('code_hash', 255)->nullable();
            $t->timestampTz('expires_at');
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->index('organization_id');
            $t->index('expires_at');
        });
        StrictSchema::harden('account_setups', [
            'account_setups_purpose_check' => '"purpose" in (\'activation\', \'recovery\', \'reset\')',
            'account_setups_token_check' => 'length("token_hash") = 64',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('account_setups');
        Schema::dropIfExists('users');
        Schema::dropIfExists('organizations');
    }
};
