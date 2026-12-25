<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\VatRate;
use App\Orders\Ordering;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Katalog für alle mit einem Konto: aktive Artikel aktiver Lieferanten (KONZEPT-SHOP Kapitel 3). */
class CatalogController extends Controller
{
    private const int PER_PAGE = 24;

    public function __invoke(Request $request): Response
    {
        $search = Str::limit(trim($request->string('suche')->toString()), 100, '');
        $category = $this->id($request, 'kategorie');
        $supplier = $this->id($request, 'lieferant');
        $type = $request->enum('art', ProductType::class);
        $rates = VatRate::current();

        $products = Product::query()->with(['supplier:id,name', 'category:id,name'])
            ->where('is_active', true)
            ->whereHas('supplier', fn (Builder $q): Builder => $q->where('is_active', true))
            ->matching($search)
            ->when($category, fn (Builder $q): Builder => $q->whereHas('category', fn (Builder $c): Builder => $c->whereKey($category)->orWhere('parent_id', $category)))
            ->when($supplier, fn (Builder $q): Builder => $q->where('supplier_id', $supplier))
            ->when($type, fn (Builder $q): Builder => $q->where('product_type', $type))
            ->orderBy('name')->orderBy('id')->paginate(self::PER_PAGE, pageName: 'seite');

        return Inertia::render('katalog', [
            'products' => array_map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'article_number' => $product->article_number,
                'description' => $product->description,
                'type' => $product->product_type->label(),
                'category' => $product->category->name,
                'supplier' => $product->supplier->name,
                'price_cents' => $product->price_cents,
                'vat_basis_points' => $rates[$product->vat_code->value] ?? null,
                'price_checked_on' => $product->price_checked_on,
            ], $products->items()),
            'total' => $products->total(),
            'page' => $products->currentPage(),
            'pageCount' => $products->lastPage(),
            'filters' => ['suche' => $search, 'kategorie' => $category ?? '', 'lieferant' => $supplier ?? '', 'art' => $type->value ?? ''],
            'categories' => array_map(fn (array $entry): array => ['value' => $entry['id'], 'label' => $entry['path']], ProductCategory::tree()),
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])->map(fn (Supplier $s): array => ['value' => $s->id, 'label' => $s->name])->all(),
            'types' => $this->choices(ProductType::cases()),
            'targets' => $this->targets(),
        ]);
    }

    /**
     * Wohin ein Artikel kommt: Warenkorb (ohne Kennung) oder eine eigene Bestellung mit Rückfrage.
     *
     * @return list<array{value: string, label: string, pupil_count: int|null}>
     */
    private function targets(): array
    {
        $orders = Order::query()->ownedBy($this->me())->where('status', OrderStatus::Returned)->orderBy('number')->get();

        return [
            ['value' => '', 'label' => 'Warenkorb', 'pupil_count' => Ordering::cart($this->me())?->pupil_count],
            ...array_values($orders->map(fn (Order $order): array => ['value' => $order->id, 'label' => "Bestellung {$order->number}", 'pupil_count' => $order->pupil_count])->all()),
        ];
    }

    private function id(Request $request, string $key): ?string
    {
        $value = $request->string($key)->toString();

        return Str::isUuid($value) ? $value : null;
    }
}
