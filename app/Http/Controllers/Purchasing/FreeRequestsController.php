<?php

namespace App\Http\Controllers\Purchasing;

use App\Enums\DecisionLevel;
use App\Enums\OrderStatus;
use App\Enums\VatCode;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Orders\OrderItemsController;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\VatRate;
use App\Orders\Ordering;
use App\Support\Decimal;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Freie Wünsche, die der Einkauf ergänzt, bevor jemand freigibt (SH14). Er sieht nur Bestellungen in diesem Zustand und
 * weder Begründung noch Klasse noch wer bestellt.
 */
class FreeRequestsController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('einkauf/wuensche', [
            'orders' => $this->orders()->with(['items', 'deliveryUnit:id,name'])->orderBy('submitted_at')->get()->map(fn (Order $order): array => [
                'id' => $order->id,
                'number' => $order->number,
                'submitted_on' => $order->submitted_at?->setTimezone((string) config('shop.timezone'))->toDateString(),
                'delivery' => $order->deliveryUnit?->name,
                'open_count' => $order->items->filter(fn (OrderItem $item): bool => $item->isOpenRequest())->count(),
            ])->all(),
        ]);
    }

    public function show(string $id): Response
    {
        $order = $this->orders()->with(['items', 'deliveryUnit:id,name'])->findOrFail($id);

        return Inertia::render('einkauf/wunsch', [
            'order' => ['id' => $order->id, 'number' => $order->number, 'delivery' => $order->deliveryUnit?->name, 'total_cents' => $order->totalCents(), 'is_complete' => ! $order->hasOpenRequests()],
            'items' => $order->items->map(fn (OrderItem $item): array => [
                ...$item->only(['id', 'name', 'quantity', 'unit_price_cents', 'vat_rate_basis_points', 'is_free_request', 'lock_version']),
                'is_open' => $item->isOpenRequest(),
            ])->all(),
            'vatCodes' => $this->choices(VatCode::cases()),
        ]);
    }

    /** Artikelbezeichnung, Preis und MWST eintragen; die bestellende Person sieht danach diese Fassung. */
    public function update(Request $request, string $id, string $item): RedirectResponse
    {
        DB::transaction(function () use ($request, $id, $item): void {
            $row = $this->locked($id)->items()->where('is_free_request', true)->whereKey($item)->firstOrFail();
            $row->assertLockVersion($request->input('lock_version'));
            $rates = VatRate::current();
            $data = $request->validate([
                'name' => ['required', 'string', 'max:200'],
                'price' => ['bail', 'required', 'string', OrderItemsController::price()],
                'vat_code' => ['bail', 'required', Rule::enum(VatCode::class), function (string $attribute, mixed $value, Closure $fail) use ($rates): void {
                    if (! isset($rates[$value])) {
                        $fail('Dieser Satz gilt heute nicht. Bitte unter «MWST-Sätze» ergänzen.');
                    }
                }],
            ], [], ['name' => 'Artikel', 'price' => 'Preis inkl. MWST', 'vat_code' => 'MWST']);
            $row->update(['name' => $data['name'], 'unit_price_cents' => Decimal::toHundredths($data['price']), 'vat_rate_basis_points' => $rates[$data['vat_code']]]);
        });

        return back()->with('status', 'Wunsch ergänzt.');
    }

    public function complete(string $id): RedirectResponse
    {
        DB::transaction(function () use ($id): void {
            $order = $this->locked($id);
            if ($order->hasOpenRequests()) {
                throw ValidationException::withMessages(['items' => 'Bitte zuerst jeden freien Wunsch ergänzen.']);
            }
            $order->update(['status' => OrderStatus::Submitted, 'awaiting_since' => now()]);
        });

        return redirect()->route('purchasing.requests')->with('status', 'Weitergegeben. Die Bestellung wartet jetzt auf die Freigabe.');
    }

    public function sendBack(Request $request, string $id): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']], [], ['reason' => 'Rückfrage'])['reason'];
        DB::transaction(fn () => Ordering::returnToRequester($this->locked($id), DecisionLevel::Completing, $reason));

        return redirect()->route('purchasing.requests')->with('status', 'Rückfrage gestellt.');
    }

    /** @return Builder<Order> */
    private function orders(): Builder
    {
        return Order::query()->where('status', OrderStatus::Completing);
    }

    private function locked(string $id): Order
    {
        return Ordering::lock($this->orders()->whereKey($id), fn (): bool => true);
    }
}
