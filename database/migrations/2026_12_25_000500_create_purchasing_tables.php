<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/* Einkauf: Bestellung beim Lieferanten, Lieferung und Rechnungsbetrag (KONZEPT-SHOP Kapitel 2 und 5). */
return new class extends Migration
{
    private const string BEFORE = '"status" in (\'draft\', \'completing\', \'submitted\', \'returned\', \'withdrawn\', \'rejected\', \'approved\')';

    private const string AFTER = '"status" in (\'draft\', \'completing\', \'submitted\', \'returned\', \'withdrawn\', \'rejected\', \'approved\', \'ordered\', \'partially_received\', \'received\', \'closed\', \'cancelled\')';

    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->string('cancel_reason', 500)->nullable();
            $t->timestampTz('closed_at')->nullable();
            $t->timestampTz('voucher_filed_at')->nullable();
        });
        Schema::table('order_items', function (Blueprint $t) {
            $t->integer('cancelled_quantity')->default(0);
            $t->unique(['organization_id', 'id']);
        });
        StrictSchema::replaceChecks('orders', [
            'orders_status_check' => self::AFTER,
            'orders_cancel_reason_check' => 'length("cancel_reason") <= 500',
            'orders_closed_check' => '("status" = \'closed\') = ("closed_at" is not null)',
            'orders_voucher_check' => '"voucher_filed_at" is null or "closed_at" is not null',
        ]);
        StrictSchema::replaceChecks('order_items', ['order_items_cancelled_check' => '"cancelled_quantity" between 0 and "quantity"']);

        Schema::create('purchase_orders', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->uuid('supplier_id');
            $t->string('number', 20);
            $t->string('supplier_reference', 100)->nullable();
            $t->date('ordered_on');
            $t->uuid('ordered_by_id')->nullable();
            $this->standard($t);
            $t->unique(['organization_id', 'number']);
            $t->index(['organization_id', 'supplier_id', 'ordered_on']);
            $t->index(['organization_id', 'ordered_by_id']);
            $t->foreign(['organization_id', 'supplier_id'])->references(['organization_id', 'id'])->on('suppliers')->restrictOnDelete();
            $t->foreign(['organization_id', 'ordered_by_id'])->references(['organization_id', 'id'])->on('users')->restrictOnDelete();
        });
        StrictSchema::harden('purchase_orders', ['purchase_orders_reference_check' => 'length("supplier_reference") between 1 and 100']);

        Schema::create('purchase_order_items', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->uuid('purchase_order_id');
            $t->uuid('order_item_id');
            $t->integer('quantity');
            $t->integer('unit_price_cents');
            $this->standard($t);
            // jede Position wird genau einmal bestellt
            $t->unique(['organization_id', 'order_item_id']);
            $t->index(['organization_id', 'purchase_order_id']);
            $t->foreign(['organization_id', 'purchase_order_id'])->references(['organization_id', 'id'])->on('purchase_orders')->restrictOnDelete();
            $t->foreign(['organization_id', 'order_item_id'])->references(['organization_id', 'id'])->on('order_items')->restrictOnDelete();
        });
        StrictSchema::harden('purchase_order_items', [
            'purchase_order_items_quantity_check' => '"quantity" between 1 and 10000',
            'purchase_order_items_unit_price_check' => '"unit_price_cents" between 0 and 100000000',
        ]);

        Schema::create('goods_receipts', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->uuid('purchase_order_item_id');
            $t->integer('quantity');
            $t->date('received_on');
            $t->uuid('received_by_id')->nullable();
            $this->standard($t);
            $t->index(['organization_id', 'purchase_order_item_id']);
            $t->index(['organization_id', 'received_by_id']);
            $t->foreign(['organization_id', 'purchase_order_item_id'])->references(['organization_id', 'id'])->on('purchase_order_items')->restrictOnDelete();
            $t->foreign(['organization_id', 'received_by_id'])->references(['organization_id', 'id'])->on('users')->restrictOnDelete();
        });
        StrictSchema::harden('goods_receipts', ['goods_receipts_quantity_check' => '"quantity" between 1 and 10000']);

        Schema::create('supplier_invoices', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->uuid('purchase_order_id');
            $t->uuid('budget_id');
            $t->string('invoice_number', 60);
            $t->date('invoiced_on');
            $t->bigInteger('amount_cents');
            $this->standard($t);
            $t->unique(['organization_id', 'purchase_order_id', 'budget_id']);
            $t->index(['organization_id', 'budget_id']);
            $t->foreign(['organization_id', 'purchase_order_id'])->references(['organization_id', 'id'])->on('purchase_orders')->restrictOnDelete();
            $t->foreign(['organization_id', 'budget_id'])->references(['organization_id', 'id'])->on('budgets')->restrictOnDelete();
        });
        StrictSchema::harden('supplier_invoices', [
            'supplier_invoices_number_check' => 'length("invoice_number") between 1 and 60',
            'supplier_invoices_amount_check' => '"amount_cents" between 0 and 10000000000',
        ]);
    }

    public function down(): void
    {
        foreach (['supplier_invoices', 'goods_receipts', 'purchase_order_items', 'purchase_orders'] as $table) {
            Schema::dropIfExists($table);
        }
        // die Zustände gibt es davor nicht: Storniertes ist beendet, alles andere wartet wieder auf den Einkauf
        DB::table('orders')->update(['closed_at' => null, 'voucher_filed_at' => null, 'status' => DB::raw("case when status = 'cancelled' then 'withdrawn' when status in ('ordered', 'partially_received', 'received', 'closed') then 'approved' else status end")]);
        StrictSchema::replaceChecks('orders', ['orders_status_check' => self::BEFORE]);
        foreach (['orders' => ['cancel_reason', 'closed', 'voucher'], 'order_items' => ['cancelled']] as $table => $checks) {
            foreach ($checks as $check) {
                DB::statement("alter table \"{$table}\" drop constraint if exists \"{$table}_{$check}_check\"");
            }
        }
        Schema::table('order_items', function (Blueprint $t) {
            $t->dropUnique(['organization_id', 'id']);
            $t->dropColumn('cancelled_quantity');
        });
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['cancel_reason', 'closed_at', 'voucher_filed_at']));
    }

    private function standard(Blueprint $t): void
    {
        $t->integer('lock_version')->default(1);
        $t->uuid('created_by_id')->nullable();
        $t->uuid('updated_by_id')->nullable();
        $t->timestampsTz();
        $t->unique(['organization_id', 'id']);
    }
};
