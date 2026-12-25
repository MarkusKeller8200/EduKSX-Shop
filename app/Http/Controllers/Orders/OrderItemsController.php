<?php

namespace App\Http\Controllers\Orders;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Orders\Ordering;
use App\Support\Decimal;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Positionen einer eigenen Bestellung, solange sie noch nicht eingereicht oder wieder offen ist. */
class OrderItemsController extends Controller
{
    /** Artikel aus dem Katalog oder freier Wunsch; ohne `order_id` in den Warenkorb. */
    public function store(Request $request): RedirectResponse
    {
        $target = $request->validate(['order_id' => ['nullable', 'uuid'], 'product_id' => ['nullable', 'uuid']]);
        DB::transaction(function () use ($request, $target): void {
            $order = isset($target['order_id'])
                ? Ordering::own($this->me(), $target['order_id'], fn (OrderStatus $status): bool => $status->isEditable())
                : Ordering::openCart($this->me());
            $amount = $this->amount($request, $order);
            if (isset($target['product_id'])) {
                $product = Product::query()->where('is_active', true)->whereHas('supplier', fn (Builder $q): Builder => $q->where('is_active', true))->whereKey($target['product_id'])->firstOrFail();
                Ordering::addProduct($order, $product, ...$amount);
            } else {
                [$quantity, $perPupil, $spare] = $amount;
                $order->items()->create([...$this->wish($request), 'is_free_request' => true, 'per_pupil' => $perPupil, 'spare_quantity' => $spare, 'quantity' => Ordering::quantity($order, $quantity, $perPupil, $spare)]);
            }
        });

        return back()->with('status', isset($target['order_id']) ? 'Zur Bestellung hinzugefügt.' : 'In den Warenkorb gelegt.');
    }

    public function update(Request $request, string $item): RedirectResponse
    {
        DB::transaction(function () use ($request, $item): void {
            [$order, $row] = $this->find($item);
            $row->assertLockVersion($request->input('lock_version'));
            [$quantity, $perPupil, $spare] = $this->amount($request, $order);
            $row->fill([...($row->is_free_request ? $this->wish($request) : []), 'per_pupil' => $perPupil, 'spare_quantity' => $spare, 'quantity' => Ordering::quantity($order, $quantity, $perPupil, $spare)]);
            if ($row->is_free_request && $row->isDirty(['name', 'unit_price_cents'])) {
                // ein geänderter Wunsch geht nochmals zum Einkauf
                $row->vat_rate_basis_points = null;
            }
            $row->save();
        });

        return back()->with('status', 'Position gespeichert.');
    }

    public function destroy(string $item): RedirectResponse
    {
        DB::transaction(fn () => $this->find($item)[1]->delete());

        return back()->with('status', 'Position entfernt.');
    }

    /** @return array{Order, OrderItem} */
    private function find(string $id): array
    {
        $orderId = OrderItem::query()->whereKey($id)->whereHas('order', fn (Builder $q): Builder => $q->ownedBy($this->me()))->firstOrFail()->order_id;
        $order = Ordering::own($this->me(), $orderId, fn (OrderStatus $status): bool => $status->isEditable());

        return [$order, $order->items()->whereKey($id)->firstOrFail()];
    }

    /** @return array{int, int|null, int|null} Menge, Stück je Kind, Reserve */
    private function amount(Request $request, Order $order): array
    {
        $labels = ['quantity' => 'Menge', 'per_pupil' => 'Stück je Kind', 'spare_quantity' => 'Reserve'];
        if (! $request->boolean('is_per_pupil')) {
            return [(int) $request->validate(['quantity' => ['required', 'integer', 'between:1,'.OrderItem::MAX_QUANTITY]], [], $labels)['quantity'], null, null];
        }
        if ($order->pupil_count === null) {
            throw ValidationException::withMessages(['is_per_pupil' => 'Wählen Sie zuerst im Warenkorb die Klasse und die Anzahl.']);
        }
        $data = $request->validate(['per_pupil' => ['required', 'integer', 'between:1,100'], 'spare_quantity' => ['required', 'integer', 'between:0,1000']], [], $labels);

        return [1, (int) $data['per_pupil'], (int) $data['spare_quantity']];
    }

    /** @return array{name: string, unit_price_cents: int|null} */
    private function wish(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'price' => ['bail', 'required', 'string', $this->price()],
        ], [], ['name' => 'Was brauchen Sie?', 'price' => 'Geschätzter Preis']);

        return ['name' => $data['name'], 'unit_price_cents' => Decimal::toHundredths($data['price'])];
    }

    public static function price(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $cents = Decimal::toHundredths((string) $value);
            if ($cents === null || $cents > 100_000_000) {
                $fail('Bitte einen Betrag in Franken eingeben, zum Beispiel 24.50.');
            }
        };
    }
}
