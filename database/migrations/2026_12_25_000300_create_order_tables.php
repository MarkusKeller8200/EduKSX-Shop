<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/* Bestellungen mit Positionen und Entscheiden (KONZEPT-SHOP Kapitel 5). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->unique(['organization_id', 'id']));

        Schema::create('orders', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->string('number', 20)->nullable();
            $t->uuid('requested_by_id')->nullable();
            $t->uuid('budget_id')->nullable();
            $t->uuid('delivery_unit_id')->nullable();
            $t->uuid('class_unit_id')->nullable();
            $t->integer('pupil_count')->nullable();
            $t->string('reason', 500)->nullable();
            $t->string('status', 20);
            $t->timestampTz('submitted_at')->nullable();
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unique(['organization_id', 'id']);
            $t->unique(['organization_id', 'number']);
            $t->index(['organization_id', 'requested_by_id', 'submitted_at']);
            $t->index(['organization_id', 'status']);
            $t->index(['organization_id', 'budget_id']);
            $t->index(['organization_id', 'delivery_unit_id']);
            $t->index(['organization_id', 'class_unit_id']);
            $t->foreign(['organization_id', 'requested_by_id'])->references(['organization_id', 'id'])->on('users')->restrictOnDelete();
            $t->foreign(['organization_id', 'budget_id'])->references(['organization_id', 'id'])->on('budgets')->restrictOnDelete();
            foreach (['delivery_unit_id', 'class_unit_id'] as $unit) {
                $t->foreign(['organization_id', $unit])->references(['organization_id', 'id'])->on('organization_units')->restrictOnDelete();
            }
        });
        StrictSchema::harden('orders', [
            'orders_status_check' => '"status" in (\'draft\', \'completing\', \'submitted\', \'returned\', \'withdrawn\')',
            'orders_pupil_count_check' => '"pupil_count" between 1 and 500',
            'orders_class_check' => '("class_unit_id" is null) = ("pupil_count" is null)',
            'orders_reason_check' => 'length("reason") <= 500',
            // ab dem Einreichen vollständig; Person und Begründung fallen später mit dem Personenbezug weg
            'orders_submitted_check' => '"status" = \'draft\' or ("number" is not null and "budget_id" is not null and "delivery_unit_id" is not null and "submitted_at" is not null)',
        ]);
        // der Warenkorb ist der eine Entwurf einer Person
        DB::statement('create unique index "orders_cart_unique" on "orders" ("organization_id", "requested_by_id") where "status" = \'draft\'');

        Schema::create('order_items', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->uuid('order_id');
            $t->uuid('product_id')->nullable();
            $t->string('name', 200);
            $t->integer('quantity');
            $t->integer('per_pupil')->nullable();
            $t->integer('spare_quantity')->nullable();
            $t->integer('unit_price_cents');
            $t->integer('vat_rate_basis_points')->nullable();
            $t->boolean('is_free_request');
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unique(['organization_id', 'order_id', 'product_id']);
            $t->index(['organization_id', 'product_id']);
            $t->foreign(['organization_id', 'order_id'])->references(['organization_id', 'id'])->on('orders')->restrictOnDelete();
            $t->foreign(['organization_id', 'product_id'])->references(['organization_id', 'id'])->on('products')->restrictOnDelete();
        });
        StrictSchema::harden('order_items', [
            'order_items_name_check' => 'length("name") between 1 and 200',
            'order_items_quantity_check' => '"quantity" between 1 and 10000',
            'order_items_per_pupil_check' => '"per_pupil" between 1 and 100',
            'order_items_spare_quantity_check' => '"spare_quantity" between 0 and 1000',
            'order_items_class_check' => '("per_pupil" is null) = ("spare_quantity" is null)',
            'order_items_unit_price_check' => '"unit_price_cents" between 0 and 100000000',
            'order_items_vat_rate_check' => '"vat_rate_basis_points" between 0 and 10000',
            'order_items_is_free_request_check' => '"is_free_request" in (0, 1)',
        ]);

        Schema::create('order_decisions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->uuid('order_id');
            $t->string('level', 20);
            $t->string('decision', 20);
            $t->uuid('decided_by_id')->nullable();
            $t->string('reason', 500)->nullable();
            $t->bigInteger('amount_cents');
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->index(['organization_id', 'order_id']);
            $t->index(['organization_id', 'decided_by_id']);
            $t->foreign(['organization_id', 'order_id'])->references(['organization_id', 'id'])->on('orders')->restrictOnDelete();
            $t->foreign(['organization_id', 'decided_by_id'])->references(['organization_id', 'id'])->on('users')->restrictOnDelete();
        });
        StrictSchema::harden('order_decisions', [
            'order_decisions_level_check' => '"level" in (\'completing\', \'first\', \'second\')',
            'order_decisions_decision_check' => '"decision" in (\'approved\', \'returned\', \'rejected\')',
            'order_decisions_reason_check' => 'length("reason") <= 500',
            'order_decisions_amount_check' => '"amount_cents" >= 0',
        ]);
    }

    public function down(): void
    {
        foreach (['order_decisions', 'order_items', 'orders'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('products', fn (Blueprint $t) => $t->dropUnique(['organization_id', 'id']));
    }
};
