<?php

namespace App\Orders;

use App\Api\Idempotency;
use App\Enums\Decision;
use App\Enums\DecisionLevel;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderDecision;
use App\Models\OrderItem;
use App\Models\Organization;
use App\Models\Product;
use App\Models\User;
use App\Models\VatRate;
use App\Support\CurrentUser;
use App\Support\LocalDate;
use Closure;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Eloquent\StaleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Regeln zum Bestellen (KONZEPT-SHOP Kapitel 2). Jede Änderung sperrt die Zeile der Bestellung und prüft danach den
 * Zustand. So ändert nach dem Einreichen niemand mehr, was jemand freigibt.
 */
final class Ordering
{
    /** Freitexte, die sich leeren lassen: Begründung, freie Wünsche, Gründe der Entscheide und des Stornos. */
    public const array TEXTS = ['reason', 'wishes', 'decisions'];

    /** Warenkorb der Person; `null`, solange nichts darin liegt. */
    public static function cart(User $user): ?Order
    {
        return Order::query()->ownedBy($user)->where('status', OrderStatus::Draft)->first();
    }

    /** Warenkorb zum Ändern, bei Bedarf neu. Zwei gleichzeitige Aufrufe erhalten denselben. */
    public static function openCart(User $user): Order
    {
        $cart = Order::query()->firstOrCreate(['requested_by_id' => $user->id, 'status' => OrderStatus::Draft]);

        return self::own($user, $cart->id, fn (OrderStatus $status): bool => $status === OrderStatus::Draft);
    }

    /**
     * Eigene Bestellung sperren; in einer Transaktion aufrufen.
     *
     * @param  Closure(OrderStatus): bool  $allows
     */
    public static function own(User $user, string $id, Closure $allows): Order
    {
        return self::lock(Order::query()->ownedBy($user)->whereKey($id), $allows);
    }

    /**
     * @param  Builder<Order>  $query
     * @param  Closure(OrderStatus): bool  $allows
     */
    public static function lock(Builder $query, Closure $allows): Order
    {
        $order = $query->lockForUpdate()->firstOrFail();
        if (! $allows($order->status)) {
            throw new StaleModel($order);
        }

        return $order;
    }

    /** Menge einer Position; bei einer Klassenbestellung gerechnet, sonst wie eingegeben. */
    public static function quantity(Order $order, int $quantity, ?int $perPupil, ?int $spare): int
    {
        $result = $perPupil === null ? $quantity : $perPupil * (int) $order->pupil_count + (int) $spare;
        if ($result > OrderItem::MAX_QUANTITY) {
            throw ValidationException::withMessages([$perPupil === null ? 'quantity' : 'per_pupil' => 'Das ergibt mehr als 10’000 Stück.']);
        }

        return $result;
    }

    /** Artikel hinzufügen. Liegt er schon in der Bestellung, erhöht sich die feste Menge bzw. gilt das neue Mass je Kind. */
    public static function addProduct(Order $order, Product $product, int $quantity, ?int $perPupil, ?int $spare): void
    {
        $item = $order->items()->where('product_id', $product->id)->first() ?? new OrderItem(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 0]);
        $sum = $perPupil === null && $item->per_pupil === null ? $item->quantity + $quantity : $quantity;
        $item->fill([...self::snapshot($product, VatRate::current()), 'per_pupil' => $perPupil, 'spare_quantity' => $spare, 'quantity' => self::quantity($order, $sum, $perPupil, $spare)])->save();
    }

    /** Klasse und Anzahl setzen und alle Mengen «je Kind» neu rechnen. Ohne Klasse bleiben die Mengen, wie sie sind. */
    public static function setClass(Order $order, ?string $classId, ?int $pupils): void
    {
        $order->update(['class_unit_id' => $classId, 'pupil_count' => $classId === null ? null : $pupils]);
        foreach ($order->items()->whereNotNull('per_pupil')->get() as $item) {
            $item->update($classId === null
                ? ['per_pupil' => null, 'spare_quantity' => null]
                : ['quantity' => self::quantity($order, 0, $item->per_pupil, $item->spare_quantity)]);
        }
    }

    /**
     * Artikel, Preise und Sätze nach dem heutigen Katalog, ohne zu speichern.
     *
     * @return list<string> Namen der Artikel, die es nicht mehr gibt
     */
    public static function refresh(Order $order): array
    {
        $order->loadMissing('items.product.supplier');
        $rates = VatRate::current();
        $gone = [];
        foreach ($order->items as $item) {
            if ($item->product === null) {
                continue;
            }
            $isAvailable = $item->product->is_active && $item->product->supplier->is_active;
            $item->fill(self::snapshot($item->product, $rates));
            if (! $isAvailable) {
                $gone[] = $item->name;
            }
        }

        return $gone;
    }

    /**
     * Bestellung in einem Zug erfassen und einreichen, ohne den Warenkorb zu berühren; in einer Transaktion aufrufen.
     *
     * @param  array{budget_id: string, delivery_unit_id: string, class_unit_id: string|null, pupil_count: int|null, reason: string}  $data
     * @param  list<array{product: Product|null, name: string|null, unit_price_cents: int|null, quantity: int, per_pupil: int|null, spare_quantity: int|null}>  $items
     */
    public static function place(User $user, array $data, array $items, int $seenCents): Order
    {
        $order = Order::query()->create([...$data, 'requested_by_id' => $user->id, 'number' => self::nextNumber($user->organization_id), 'status' => OrderStatus::Submitted, 'submitted_at' => now(), 'awaiting_since' => now()]);
        foreach ($items as ['product' => $product, 'name' => $name, 'unit_price_cents' => $price, 'quantity' => $quantity, 'per_pupil' => $perPupil, 'spare_quantity' => $spare]) {
            if ($product !== null) {
                self::addProduct($order, $product, $quantity, $perPupil, $spare);
            } else {
                $order->items()->create(['name' => $name, 'unit_price_cents' => $price, 'is_free_request' => true, 'per_pupil' => $perPupil, 'spare_quantity' => $spare, 'quantity' => self::quantity($order, $quantity, $perPupil, $spare)]);
            }
        }
        self::submit($order, $seenCents);

        return $order;
    }

    /** Einreichen: Preise festhalten, Nummer vergeben; mit einem freien Wunsch zuerst zum Einkauf (SH14). */
    public static function submit(Order $order, int $seenCents): void
    {
        $gone = self::refresh($order);
        $error = match (true) {
            $order->items->isEmpty() => 'Der Warenkorb ist leer.',
            $gone !== [] => 'Diese Artikel gibt es nicht mehr: '.implode(', ', $gone).'. Bitte entfernen.',
            // eingereicht wird genau der Betrag, den die Person gesehen hat
            $order->totalCents() !== $seenCents => 'Preise oder Mengen haben sich geändert. Bitte prüfen Sie den neuen Betrag und reichen Sie nochmals ein.',
            default => null,
        };
        if ($error !== null) {
            throw ValidationException::withMessages(['items' => $error]);
        }
        foreach ($order->items as $item) {
            $item->save();
        }
        $isWaiting = ! $order->hasOpenRequests();
        $order->update([
            'number' => $order->number ?? self::nextNumber($order->organization_id),
            'status' => $isWaiting ? OrderStatus::Submitted : OrderStatus::Completing,
            'submitted_at' => now(),
            'awaiting_since' => $isWaiting ? now() : null,
            // nach einer Rückfrage verfallen frühere Freigaben
            'round' => $order->status === OrderStatus::Returned ? $order->round + 1 : $order->round,
        ]);
    }

    /** Rückfrage an die bestellende Person, vom Einkauf oder von einer freigebenden Person. */
    public static function returnToRequester(Order $order, DecisionLevel $level, string $reason): void
    {
        self::record($order, $level, Decision::Returned, $reason);
        $order->update(['status' => OrderStatus::Returned, 'awaiting_since' => null]);
    }

    /** Entscheid festhalten; im Sicherheitsprotokoll ohne Grund. */
    public static function record(Order $order, DecisionLevel $level, Decision $decision, ?string $reason): void
    {
        $order->decisions()->create(['level' => $level, 'decision' => $decision, 'decided_by_id' => CurrentUser::id(), 'reason' => $reason, 'amount_cents' => $order->totalCents(), 'round' => $order->round]);
        LocalLogin::log("order.{$decision->value}", $order->organization_id, new Actor('user', CurrentUser::id()), ['order_id' => $order->id, 'level' => $level->value]);
    }

    /**
     * Freitext leeren, in dem trotz Hinweis etwas steht, das nicht hineingehört (KONZEPT-SHOP Kapitel 6). In der Historie
     * steht der Wert nie, im Protokoll nur, dass geleert wurde.
     */
    public static function eraseText(User $user, string $number, string $text): void
    {
        DB::transaction(function () use ($user, $number, $text): void {
            $order = Order::query()->where('number', $number)->whereIn('budget_id', Approvals::budgetIds($user))->lockForUpdate()->first();
            if ($order === null) {
                throw ValidationException::withMessages(['number' => 'In Ihren Budgets gibt es keine Bestellung mit dieser Nummer.']);
            }
            if ($text === 'decisions' && $order->requested_by_id === $user->id) {
                throw ValidationException::withMessages(['text' => 'Gründe zu Ihrer eigenen Bestellung entfernt eine andere zuständige Person.']);
            }
            match ($text) {
                'reason' => $order->update(['reason' => null]),
                'wishes' => $order->items()->where('is_free_request', true)->get()->each(fn (OrderItem $item): bool => $item->update(['name' => 'Freier Wunsch (Text entfernt)'])),
                default => [
                    $order->update(['cancel_reason' => null]),
                    $order->decisions()->whereNotNull('reason')->get()->each(fn (OrderDecision $decision): bool => $decision->update(['reason' => null])),
                ],
            };
            Idempotency::forgetResponses($order);
            LocalLogin::log('order.text_erased', $order->organization_id, new Actor('user', $user->id), ['order_id' => $order->id, 'text' => $text]);
        });
    }

    /** Positionen in den Warenkorb übernehmen, mit heutigem Preis. @return int Anzahl Artikel, die es nicht mehr gibt */
    public static function reorder(Order $order, User $user): int
    {
        $isNew = self::cart($user) === null;
        $cart = self::openCart($user);
        if ($isNew) {
            $cart->update($order->only(['delivery_unit_id', 'class_unit_id', 'pupil_count']));
        }
        $missing = 0;
        foreach ($order->items()->with('product.supplier')->get() as $item) {
            $perPupil = $cart->pupil_count === null ? null : $item->per_pupil;
            $spare = $perPupil === null ? null : $item->spare_quantity;
            if ($item->product === null) {
                $cart->items()->create([...$item->only(['name', 'unit_price_cents', 'is_free_request']), 'per_pupil' => $perPupil, 'spare_quantity' => $spare, 'quantity' => self::quantity($cart, $item->quantity, $perPupil, $spare)]);
            } elseif ($item->product->is_active && $item->product->supplier->is_active) {
                self::addProduct($cart, $item->product, $item->quantity, $perPupil, $spare);
            } else {
                $missing++;
            }
        }

        return $missing;
    }

    /**
     * @param  array<string, int>  $rates
     * @return array{name: string, unit_price_cents: int, vat_rate_basis_points: int|null}
     */
    private static function snapshot(Product $product, array $rates): array
    {
        return ['name' => $product->name, 'unit_price_cents' => $product->price_cents, 'vat_rate_basis_points' => $rates[$product->vat_code->value] ?? null];
    }

    /** Fortlaufend je Schule und Jahr, z. B. 2026-0001 oder EK-2026-0001; die Sperre der Schule verhindert doppelte Nummern. */
    public static function nextNumber(string $organizationId, string $table = 'orders', string $prefix = ''): string
    {
        Organization::query()->whereKey($organizationId)->lockForUpdate()->firstOrFail();
        $start = $prefix.substr(LocalDate::today(), 0, 4).'-';
        $last = (int) DB::table($table)->where('organization_id', $organizationId)->whereLike('number', "{$start}%")->max(DB::raw("cast(split_part(number, '-', -1) as integer)"));

        return sprintf('%s%04d', $start, $last + 1);
    }
}
