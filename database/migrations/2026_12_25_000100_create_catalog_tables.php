<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Katalog (KONZEPT-SHOP Kapitel 5): Lieferanten, Kategorien, MWST-Sätze und Artikel je Organisation. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->string('name', 120);
            $t->string('website_url', 255)->nullable();
            $t->string('customer_number', 60)->nullable();
            $t->string('order_email', 254)->nullable();
            $t->boolean('is_active')->default(true);
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unique(['organization_id', 'id']);   // Ziel der Fremdschlüssel mit Organisation
            $t->unique(['organization_id', 'name']);
        });
        StrictSchema::harden('suppliers', [
            'suppliers_name_check' => 'length("name") between 1 and 120',
            'suppliers_is_active_check' => '"is_active" in (0, 1)',
        ]);

        Schema::create('product_categories', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->uuid('parent_id')->nullable();
            $t->string('name', 120);
            $t->integer('position')->default(0);
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unique(['organization_id', 'id']);
            $t->unique(['organization_id', 'name']);
            $t->index(['organization_id', 'parent_id']);
            $t->foreign(['organization_id', 'parent_id'])->references(['organization_id', 'id'])->on('product_categories')->restrictOnDelete();
        });
        StrictSchema::harden('product_categories', [
            'product_categories_name_check' => 'length("name") between 1 and 120',
            'product_categories_parent_check' => '"parent_id" <> "id"',
            'product_categories_position_check' => '"position" between 0 and 9999',
        ]);

        Schema::create('vat_rates', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->string('code', 20);
            $t->integer('rate_basis_points');
            $t->date('valid_from');
            $t->date('valid_until')->nullable();
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unique(['organization_id', 'code', 'valid_from']);
        });
        StrictSchema::harden('vat_rates', [
            'vat_rates_code_check' => '"code" in (\'standard\', \'reduced\')',
            'vat_rates_rate_check' => '"rate_basis_points" between 0 and 10000',
            'vat_rates_valid_check' => '"valid_until" >= "valid_from"',
        ]);

        Schema::create('products', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->uuid('supplier_id');
            $t->uuid('category_id');
            $t->string('article_number', 60);
            $t->string('name', 160);
            $t->text('description')->nullable();
            $t->string('product_type', 20);
            $t->integer('price_cents');
            $t->string('vat_code', 20);
            $t->date('price_checked_on')->nullable();
            $t->boolean('is_active')->default(true);
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unique(['organization_id', 'supplier_id', 'article_number']);
            $t->index(['organization_id', 'category_id']);
            $t->index(['organization_id', 'name']);
            $t->foreign(['organization_id', 'supplier_id'])->references(['organization_id', 'id'])->on('suppliers')->restrictOnDelete();
            $t->foreign(['organization_id', 'category_id'])->references(['organization_id', 'id'])->on('product_categories')->restrictOnDelete();
        });
        StrictSchema::harden('products', [
            'products_article_number_check' => 'length("article_number") between 1 and 60',
            'products_name_check' => 'length("name") between 1 and 160',
            'products_description_check' => 'length("description") <= 1000',
            'products_product_type_check' => '"product_type" in (\'hardware\', \'software\', \'accessory\')',
            'products_price_check' => '"price_cents" between 0 and 100000000',
            'products_vat_code_check' => '"vat_code" in (\'standard\', \'reduced\')',
            'products_is_active_check' => '"is_active" in (0, 1)',
        ]);
    }

    public function down(): void
    {
        foreach (['products', 'vat_rates', 'product_categories', 'suppliers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
