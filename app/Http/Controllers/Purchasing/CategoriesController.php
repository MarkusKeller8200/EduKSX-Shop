<?php

namespace App\Http\Controllers\Purchasing;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Kategorien in höchstens zwei Ebenen. */
class CategoriesController extends Controller
{
    public function index(): Response
    {
        $counts = Product::query()->toBase()->selectRaw('category_id, count(*) as total')->groupBy('category_id')->pluck('total', 'category_id');

        return Inertia::render('einkauf/kategorien', [
            'categories' => array_map(fn (array $entry): array => [...$entry, 'product_count' => (int) ($counts[$entry['id']] ?? 0)], ProductCategory::tree()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        ProductCategory::query()->create($this->data($request));

        return redirect()->route('purchasing.kategorien')->with('status', 'Kategorie angelegt.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $category = ProductCategory::query()->findOrFail($id);
        $category->assertLockVersion($request->input('lock_version'));
        $category->update($this->data($request, $id));

        return redirect()->route('purchasing.kategorien')->with('status', 'Kategorie gespeichert.');
    }

    /** @return array<string, mixed> */
    private function data(Request $request, ?string $id = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', $this->uniqueName(ProductCategory::class, $id)],
            'parent_id' => ['bail', 'nullable', 'uuid', fn (string $attribute, mixed $value, Closure $fail) => $this->checkParent((string) $value, $id, $fail)],
            'position' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [], ['name' => 'Name', 'parent_id' => 'Gehört zu', 'position' => 'Reihenfolge']);
    }

    private function checkParent(string $parent, ?string $id, Closure $fail): void
    {
        if ($parent === $id || ! ProductCategory::query()->whereKey($parent)->whereNull('parent_id')->exists()) {
            $fail('Bitte eine Hauptkategorie wählen.');
        } elseif ($id !== null && ProductCategory::query()->where('parent_id', $id)->exists()) {
            $fail('Diese Kategorie hat selbst Unterkategorien und bleibt darum eine Hauptkategorie.');
        }
    }
}
