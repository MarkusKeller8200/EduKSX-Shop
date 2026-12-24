<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/* Schulhäuser, Fachschaften und Klassen, Budgets und Zuständigkeiten (KONZEPT-SHOP Kapitel 4 und 5); neue Rolle finance. */
return new class extends Migration
{
    public function up(): void
    {
        StrictSchema::replaceChecks('users', ['users_role_check' => '"role" in (\'reader\', \'editor\', \'finance\', \'admin\')']);

        // Ziel des Fremdschlüssels mit Organisation: Zuständig ist nur, wer zur gleichen Schule gehört
        Schema::table('users', fn (Blueprint $t) => $t->unique(['organization_id', 'id']));

        Schema::create('organization_units', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->uuid('platform_id')->nullable();
            $t->string('unit_type', 20);
            $t->string('name', 120);
            $t->string('school_year', 7)->nullable();
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unique(['organization_id', 'id']);
            $t->unique(['organization_id', 'platform_id']);
            $t->index(['organization_id', 'unit_type', 'name']);
        });
        StrictSchema::harden('organization_units', [
            'organization_units_unit_type_check' => '"unit_type" in (\'school_house\', \'department\', \'class\')',
            'organization_units_name_check' => 'length("name") between 1 and 120',
            // nur Klassen gelten für ein Schuljahr, z. B. 2026/27
            'organization_units_school_year_check' => '("unit_type" = \'class\' and "school_year" is not null and length("school_year") = 7) or ("unit_type" <> \'class\' and "school_year" is null)',
        ]);

        Schema::create('budgets', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->uuid('unit_id');
            $t->string('name', 120);
            $t->string('account_code', 40)->nullable();
            $t->date('valid_from');
            $t->date('valid_until');
            $t->bigInteger('amount_cents');
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unique(['organization_id', 'id']);
            $t->index(['organization_id', 'unit_id']);
            $t->index(['organization_id', 'valid_until']);
            $t->foreign(['organization_id', 'unit_id'])->references(['organization_id', 'id'])->on('organization_units')->restrictOnDelete();
        });
        StrictSchema::harden('budgets', [
            'budgets_name_check' => 'length("name") between 1 and 120',
            'budgets_valid_check' => '"valid_until" >= "valid_from"',
            'budgets_amount_check' => '"amount_cents" between 0 and 10000000000',
        ]);

        Schema::create('budget_approvers', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->uuid('budget_id');
            $t->uuid('user_id');
            $t->string('level', 20);
            $t->date('valid_from');
            $t->date('valid_until');
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->index(['organization_id', 'budget_id']);
            $t->index(['organization_id', 'user_id']);
            $t->foreign(['organization_id', 'budget_id'])->references(['organization_id', 'id'])->on('budgets')->restrictOnDelete();
            $t->foreign(['organization_id', 'user_id'])->references(['organization_id', 'id'])->on('users')->restrictOnDelete();
        });
        StrictSchema::harden('budget_approvers', [
            'budget_approvers_level_check' => '"level" in (\'first\', \'second\')',
            'budget_approvers_valid_check' => '"valid_until" >= "valid_from"',
        ]);
    }

    public function down(): void
    {
        foreach (['budget_approvers', 'budgets', 'organization_units'] as $table) {
            Schema::dropIfExists($table);
        }
        // die Rolle gibt es davor nicht; reader hat die wenigsten Rechte
        DB::table('users')->where('role', 'finance')->update(['role' => 'reader']);
        Schema::table('users', fn (Blueprint $t) => $t->dropUnique(['organization_id', 'id']));
        StrictSchema::replaceChecks('users', ['users_role_check' => '"role" in (\'reader\', \'editor\', \'admin\')']);
    }
};
