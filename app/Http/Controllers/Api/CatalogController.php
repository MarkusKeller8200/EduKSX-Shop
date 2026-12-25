<?php

namespace App\Http\Controllers\Api;

use App\Enums\ProductType;
use App\Enums\UnitType;
use App\Models\Budget;
use App\Models\OrganizationUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\VatRate;
use App\Orders\OrderRules;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Was es zum Bestellen über die API braucht: Artikel, Kategorien, Budgets, Schulhäuser und Klassen; nur lesen. */
class CatalogController extends ApiController
{
    /** Wie im Katalog der Oberfläche: aktive Artikel aktiver Lieferanten. */
    public function products(Request $request): JsonResponse
    {
        $filters = $this->filters($request, [
            'q' => ['nullable', 'string', 'max:100', function (string $attribute, mixed $value, Closure $fail): void {
                // PostgreSQL kennt das Zeichen NUL nicht und nimmt nur gültiges UTF-8
                if (is_string($value) && (str_contains($value, "\0") || ! mb_check_encoding($value, 'UTF-8'))) {
                    $fail('Die Suche enthält ein ungültiges Zeichen.');
                }
            }],
            'category_id' => ['nullable', 'uuid'],
            'supplier_id' => ['nullable', 'uuid'],
            'product_type' => ['nullable', Rule::enum(ProductType::class)],
        ]);
        $rates = VatRate::current();
        $query = OrderRules::availableProducts()->with(['supplier:id,name', 'category:id,name'])
            ->matching($filters['q'] ?? '')
            ->when($filters['category_id'] ?? null, fn (Builder $q, string $id): Builder => $q->inCategory($id))
            ->when($filters['supplier_id'] ?? null, fn (Builder $q, string $id): Builder => $q->where('supplier_id', $id))
            ->when($filters['product_type'] ?? null, fn (Builder $q, string $type): Builder => $q->where('product_type', $type));

        return $this->page($request, $query, ['name', 'price_cents'], 'name,id', fn (Product $product): array => [
            ...$product->only(['id', 'name', 'article_number', 'description']),
            'product_type' => $product->product_type->value,
            'product_type_label' => $product->product_type->label(),
            'category_id' => $product->category_id,
            'category_name' => $product->category->name,
            'supplier_id' => $product->supplier_id,
            'supplier_name' => $product->supplier->name,
            'price_cents' => $product->price_cents,
            'currency' => 'CHF',
            'vat_rate_basis_points' => $rates[$product->vat_code->value] ?? null,
            'price_checked_on' => $product->price_checked_on,
        ]);
    }

    public function categories(Request $request): JsonResponse
    {
        $this->filters($request);

        return $this->page($request, ProductCategory::query(), ['name', 'position'], 'position,name,id', fn (ProductCategory $category): array => $category->only(['id', 'parent_id', 'name', 'position']));
    }

    /** Schulhäuser für die Lieferung und Klassen; Fachschaften braucht es zum Bestellen nicht. */
    public function units(Request $request): JsonResponse
    {
        $types = [UnitType::SchoolHouse, UnitType::SchoolClass];
        $type = $this->filters($request, ['unit_type' => ['nullable', Rule::enum(UnitType::class)->only($types)]])['unit_type'] ?? null;

        return $this->page($request, OrganizationUnit::query()->whereIn('unit_type', $type === null ? $types : [$type]), ['name'], 'name,id', fn (OrganizationUnit $unit): array => [
            'id' => $unit->id,
            'unit_type' => $unit->unit_type->value,
            'unit_type_label' => $unit->unit_type->label(),
            'name' => $unit->name,
            'school_year' => $unit->school_year,
        ]);
    }

    /** Budgets, die heute gelten, ohne Kredit und Stand (SH9) und ohne Namen der Freigebenden. */
    public function budgets(Request $request): JsonResponse
    {
        $this->filters($request);

        return $this->page($request, OrderRules::openBudgets()->with('unit:id,name,unit_type'), ['name'], 'name,id', fn (Budget $budget): array => [
            'id' => $budget->id,
            'name' => $budget->name,
            'unit_name' => $budget->unit->name,
            'unit_type' => $budget->unit->unit_type->value,
            'unit_type_label' => $budget->unit->unit_type->label(),
        ]);
    }
}
