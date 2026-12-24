<?php

namespace App\Http\Controllers\Purchasing;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SuppliersController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('einkauf/lieferanten', [
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name', 'website_url', 'customer_number', 'order_email', 'is_active', 'lock_version']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Supplier::query()->create($this->data($request));

        return redirect()->route('purchasing.lieferanten')->with('status', 'Lieferant angelegt.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $supplier = Supplier::query()->findOrFail($id);
        $supplier->assertLockVersion($request->input('lock_version'));
        $supplier->update($this->data($request, $id));

        return redirect()->route('purchasing.lieferanten')->with('status', 'Lieferant gespeichert.');
    }

    /** @return array<string, mixed> */
    private function data(Request $request, ?string $id = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', $this->uniqueName(Supplier::class, $id)],
            'website_url' => ['nullable', 'string', 'max:255', 'url:https,http'],
            'customer_number' => ['nullable', 'string', 'max:60'],
            'order_email' => ['nullable', 'string', 'max:254', 'email'],
            'is_active' => ['required', 'boolean'],
        ], [], ['name' => 'Name', 'website_url' => 'Website', 'customer_number' => 'Kundennummer', 'order_email' => 'E-Mail für Bestellungen', 'is_active' => 'Aktiv']);
    }
}
