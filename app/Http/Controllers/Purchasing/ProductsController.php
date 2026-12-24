<?php

namespace App\Http\Controllers\Purchasing;

use App\Catalog\ProductFields;
use App\Catalog\ProductImport;
use App\Enums\ProductType;
use App\Enums\VatCode;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Support\Decimal;
use App\Support\LocalDate;
use App\Support\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Artikel pflegen, auch inaktive. */
class ProductsController extends Controller
{
    private const int PER_PAGE = 50;

    public function index(Request $request): Response
    {
        $search = Str::limit(trim($request->string('suche')->toString()), 100, '');
        $products = Product::query()->with(['supplier:id,name', 'category:id,name'])->matching($search)
            ->orderBy('name')->orderBy('id')->paginate(self::PER_PAGE, pageName: 'seite');

        return Inertia::render('einkauf/artikel', [
            'products' => array_map(fn (Product $product): array => [
                ...$product->only(['id', 'supplier_id', 'category_id', 'article_number', 'name', 'description', 'price_cents', 'price_checked_on', 'is_active', 'lock_version']),
                'product_type' => $product->product_type->value,
                'vat_code' => $product->vat_code->value,
                'price' => Decimal::fromHundredths($product->price_cents),
                'supplier' => $product->supplier->name,
                'category' => $product->category->name,
            ], $products->items()),
            'search' => $search,
            'total' => $products->total(),
            'page' => $products->currentPage(),
            'pageCount' => $products->lastPage(),
            'categories' => array_map(fn (array $entry): array => ['value' => $entry['id'], 'label' => $entry['path']], ProductCategory::tree()),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name', 'is_active'])->map(fn (Supplier $s): array => ['value' => $s->id, 'label' => $s->is_active ? $s->name : "{$s->name} (inaktiv)"])->all(),
            'types' => $this->choices(ProductType::cases()),
            'vatCodes' => $this->choices(VatCode::cases()),
            'today' => LocalDate::today(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Product::query()->create($this->data($request));

        return back()->with('status', 'Artikel angelegt.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $product = Product::query()->findOrFail($id);
        $product->assertLockVersion($request->input('lock_version'));
        $product->update($this->data($request, $id));

        return back()->with('status', 'Artikel gespeichert.');
    }

    /** @return array<string, mixed> */
    private function data(Request $request, ?string $id = null): array
    {
        $own = fn (string $table) => Rule::exists($table, 'id')->where('organization_id', Organization::id());
        $data = $request->validate([
            ...ProductFields::rules(),
            'supplier_id' => ['bail', 'required', 'uuid', $own('suppliers')],
            'category_id' => ['bail', 'required', 'uuid', $own('product_categories')],
        ], [], ['supplier_id' => 'Lieferant', 'category_id' => 'Kategorie'] + ProductImport::REQUIRED + ProductImport::OPTIONAL);
        $request->validate(['article_number' => [Rule::unique('products', 'article_number')->ignore($id)
            ->where('organization_id', Organization::id())->where('supplier_id', $data['supplier_id'])]],
            ['article_number.unique' => 'Diese Artikelnummer gibt es bei diesem Lieferanten schon.']);

        return ProductFields::columns($data);
    }
}
