<?php

namespace App\Orders;

use App\Enums\Decision;
use App\Enums\OrderStatus;
use App\Models\Budget;
use App\Models\GoodsReceipt;
use App\Models\Order;
use App\Models\OrderDecision;
use App\Models\OrderItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Support\InstanceSettings;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Data\Actor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Regeln des Einkaufs (KONZEPT-SHOP Kapitel 2, 4 und SH12). Jeder Schritt sperrt zuerst die Budgets, dann die betroffenen
 * Bestellungen, beide nach Kennung geordnet. Der Zustand folgt immer aus den Positionen ({@see refreshStatus}).
 */
final class Purchasing
{
    /**
     * Freigegebene Positionen, die noch niemand bestellt oder storniert hat.
     *
     * @return Builder<OrderItem>
     */
    public static function openItems(): Builder
    {
        return OrderItem::query()->whereColumn('cancelled_quantity', '<', 'quantity')->whereDoesntHave('purchase')
            ->whereHas('order', fn (Builder $q): Builder => $q->whereIn('status', OrderStatus::inPurchasing()));
    }

    /**
     * Offene Positionen, die sich bei einem Lieferanten bestellen lassen: seine Artikel und jeder freie Wunsch.
     *
     * @return Builder<OrderItem>
     */
    public static function openItemsFor(Supplier $supplier): Builder
    {
        return self::openItems()->where(fn (Builder $q): Builder => $q->whereNull('product_id')->orWhereHas('product', fn (Builder $p): Builder => $p->where('supplier_id', $supplier->id)));
    }

    /**
     * Positionen gesammelt bestellen.
     *
     * @param  array<string, int>  $prices  Kennung der Position → Preis je Stück in Rappen
     */
    public static function order(User $user, Supplier $supplier, array $prices, string $orderedOn, ?string $reference): PurchaseOrder
    {
        return DB::transaction(function () use ($user, $supplier, $prices, $orderedOn, $reference): PurchaseOrder {
            $orders = self::lockOrders(OrderItem::query()->whereKey(array_keys($prices))->pluck('order_id')->all());
            $items = self::openItemsFor($supplier)->whereKey(array_keys($prices))->orderBy('created_at')->orderBy('id')->get();
            if ($items->isEmpty() || $items->count() !== count($prices)) {
                throw ValidationException::withMessages(['items' => 'Jemand hat inzwischen etwas geändert. Bitte laden Sie die Seite neu.']);
            }
            foreach ($orders as $order) {
                self::assertWithinApproval($order, $prices);
            }
            $purchase = PurchaseOrder::query()->create(['supplier_id' => $supplier->id, 'number' => Ordering::nextNumber($supplier->organization_id, 'purchase_orders', 'EK-'), 'supplier_reference' => $reference, 'ordered_on' => $orderedOn, 'ordered_by_id' => $user->id]);
            foreach ($items as $item) {
                $purchase->items()->create(['order_item_id' => $item->id, 'quantity' => $item->activeQuantity(), 'unit_price_cents' => $prices[$item->id]]);
            }
            $orders->each(self::refreshStatus(...));

            return $purchase;
        });
    }

    /**
     * Neue Preise einer noch nicht bestellten Bestellung nochmals zur Freigabe geben (SH12).
     *
     * @param  array<string, int>  $prices  Kennung der Position → Preis je Stück in Rappen
     */
    public static function reprice(User $user, string $orderId, array $prices): Order
    {
        return DB::transaction(function () use ($user, $orderId, $prices): Order {
            $order = self::lockOrder($orderId);
            if ($order->status !== OrderStatus::Approved || $order->items->contains(fn (OrderItem $i): bool => $i->purchase !== null)) {
                throw ValidationException::withMessages(['items' => 'Ein Teil dieser Bestellung ist schon bestellt. Bitte stornieren Sie die Position; sie lässt sich neu bestellen.']);
            }
            [$gone, $items] = $order->items->partition(fn (OrderItem $i): bool => $i->activeQuantity() === 0);
            abort_unless($items->whereIn('id', array_keys($prices))->count() === count($prices), 404);
            $before = $order->totalCents();
            $items->each(fn (OrderItem $i): bool => $i->update(['unit_price_cents' => $prices[$i->id] ?? $i->unit_price_cents]));
            if ($order->totalCents() <= $before) {
                throw ValidationException::withMessages(['items' => 'Die Bestellung wird nicht teurer. Sie können direkt bestellen.']);
            }
            // zur Freigabe geht nur, was noch gilt
            $gone->each(fn (OrderItem $i): ?bool => $i->delete());
            $order->update(['status' => OrderStatus::Submitted, 'awaiting_since' => now(), 'round' => $order->round + 1]);
            LocalLogin::log('order.repriced', $order->organization_id, new Actor('user', $user->id), ['order_id' => $order->id, 'old_cents' => $before, 'new_cents' => $order->totalCents()]);

            return $order;
        });
    }

    /** Nicht Geliefertes stornieren; was geliefert ist, bleibt. */
    public static function cancel(User $user, string $itemId, string $reason): Order
    {
        return DB::transaction(function () use ($user, $itemId, $reason): Order {
            $order = self::lockOrder(OrderItem::query()->whereKey($itemId)->firstOrFail()->order_id);
            abort_unless(in_array($order->status, OrderStatus::inPurchasing(), true), 404);
            $item = $order->items->find(strtolower($itemId)) ?? abort(404);
            $open = $item->activeQuantity() - ($item->purchase?->receivedQuantity() ?? 0);
            if ($open === 0) {
                throw ValidationException::withMessages(['reason' => 'Von dieser Position ist nichts mehr offen.']);
            }
            $item->update(['cancelled_quantity' => $item->cancelled_quantity + $open]);
            $order->update(['cancel_reason' => $reason]);
            LocalLogin::log('order.cancelled', $order->organization_id, new Actor('user', $user->id), ['order_id' => $order->id, 'quantity' => $open]);
            self::refreshStatus($order);

            return $order;
        });
    }

    /**
     * Lieferung erfassen.
     *
     * @param  Builder<PurchaseOrderItem>  $scope  Positionen, die die Person erfassen darf
     * @param  array<string, int>  $quantities  Kennung der bestellten Position → gelieferte Stück
     */
    public static function receive(User $user, Builder $scope, array $quantities, string $receivedOn): void
    {
        DB::transaction(function () use ($user, $scope, $quantities, $receivedOn): void {
            $find = fn (): Collection => (clone $scope)->whereKey(array_keys($quantities))->with(['orderItem', 'receipts', 'purchaseOrder.invoices'])->get();
            $lines = $find();
            abort_if($lines->isEmpty() || $lines->count() !== count($quantities), 404);
            $orders = self::lockOrders($lines->map(fn (PurchaseOrderItem $line): string => $line->orderItem->order_id)->all());
            foreach ($find() as $line) {
                $purchase = $line->purchaseOrder;
                // wer bestellt hat, erfasst höchstens eines von Lieferung und Rechnungsbetrag
                if ($purchase->ordered_by_id === $user->id && $purchase->invoices->contains(fn (SupplierInvoice $i): bool => in_array($user->id, [$i->created_by_id, $i->updated_by_id], true))) {
                    throw ValidationException::withMessages(['quantities' => 'Sie haben hier bestellt und einen Rechnungsbetrag erfasst. Die Lieferung erfasst eine andere Person.']);
                }
                if ($purchase->ordered_on > $receivedOn) {
                    throw ValidationException::withMessages(['received_on' => 'Die Lieferung kann nicht vor der Bestellung liegen.']);
                }
                if ($quantities[$line->id] > $line->openQuantity()) {
                    throw ValidationException::withMessages(['quantities' => "Von «{$line->orderItem->name}» sind nur noch {$line->openQuantity()} Stück offen."]);
                }
                $line->receipts()->create(['quantity' => $quantities[$line->id], 'received_on' => $receivedOn, 'received_by_id' => $user->id]);
            }
            $orders->each(self::refreshStatus(...));
        });
    }

    /** Irrtümlich erfasste Lieferung zurücknehmen, solange der Rechnungsbetrag fehlt. */
    public static function undoReceipt(string $receiptId): void
    {
        DB::transaction(function () use ($receiptId): void {
            $line = GoodsReceipt::query()->with('purchaseOrderItem.orderItem')->findOrFail($receiptId)->purchaseOrderItem;
            $order = self::lockOrder($line->orderItem->order_id);
            if (SupplierInvoice::query()->where('purchase_order_id', $line->purchase_order_id)->where('budget_id', $order->budget_id)->exists()) {
                throw ValidationException::withMessages(['receipt' => 'Der Rechnungsbetrag ist schon erfasst.']);
            }
            GoodsReceipt::query()->findOrFail($receiptId)->delete();
            self::refreshStatus($order);
        });
    }

    /**
     * Rechnungsbetrag eines Budgets erfassen oder berichtigen. Damit wird aus dem reservierten der verbrauchte Betrag.
     *
     * @param  array{invoice_number: string, invoiced_on: string, amount_cents: int}  $values
     */
    public static function invoice(User $user, PurchaseOrder $purchase, string $budgetId, array $values, ?int $seenVersion): void
    {
        DB::transaction(function () use ($user, $purchase, $budgetId, $values, $seenVersion): void {
            $lines = fn (): Collection => self::linesOf($purchase, $budgetId);
            abort_if($lines()->isEmpty(), 404);
            $orders = self::lockOrders($lines()->map(fn (PurchaseOrderItem $line): string => $line->orderItem->order_id)->all());
            $error = self::invoiceBlock($user, $purchase, $lines(), $orders);
            if ($error !== null) {
                throw ValidationException::withMessages(['amount' => $error]);
            }
            $invoice = $purchase->invoices()->where('budget_id', $budgetId)->first() ?? new SupplierInvoice(['purchase_order_id' => $purchase->id, 'budget_id' => $budgetId]);
            if ($invoice->exists) {
                $invoice->assertLockVersion($seenVersion);
            }
            $action = $invoice->exists ? 'order.invoice_changed' : 'order.invoiced';
            $invoice->fill($values)->save();
            LocalLogin::log($action, $purchase->organization_id, new Actor('user', $user->id), ['purchase_order_id' => $purchase->id, 'budget_id' => $budgetId, 'amount_cents' => $invoice->amount_cents]);
            $orders->each(self::refreshStatus(...));
        });
    }

    /** Was in einem Kalenderjahr bei einem Lieferanten bestellt ist, für den Hinweis zum Vergaberecht (SH15). */
    public static function yearTotal(Supplier $supplier, string $year): int
    {
        return (int) PurchaseOrderItem::query()->join('purchase_orders as p', 'p.id', '=', 'purchase_order_items.purchase_order_id')->join('order_items as i', 'i.id', '=', 'purchase_order_items.order_item_id')
            ->where('p.supplier_id', $supplier->id)->whereBetween('p.ordered_on', ["{$year}-01-01", "{$year}-12-31"])->toBase()
            ->sum(DB::raw('(i.quantity - i.cancelled_quantity)::bigint * purchase_order_items.unit_price_cents'));
    }

    /**
     * Warum die Person den Rechnungsbetrag jetzt nicht erfassen kann; `null`, wenn sie es kann (Funktionstrennung).
     *
     * @param  Collection<int, PurchaseOrderItem>  $lines
     * @param  Collection<int, Order>  $orders
     */
    public static function invoiceBlock(User $user, PurchaseOrder $purchase, Collection $lines, Collection $orders): ?string
    {
        $received = PurchaseOrderItem::query()->where('purchase_order_id', $purchase->id)->whereHas('receipts', fn (Builder $q): Builder => $q->where('received_by_id', $user->id));

        return match (true) {
            $lines->contains(fn (PurchaseOrderItem $line): bool => $line->openQuantity() > 0) => 'Zuerst muss alles geliefert oder storniert sein.',
            $orders->contains(fn (Order $order): bool => $order->voucher_filed_at !== null) => 'Der Bestellbeleg ist schon abgelegt.',
            $orders->contains(fn (Order $order): bool => $order->requested_by_id === $user->id
                || $order->decisions->contains(fn (OrderDecision $d): bool => $d->decided_by_id === $user->id && $d->decision === Decision::Approved)) => 'Sie haben hier selbst bestellt oder freigegeben. Den Rechnungsbetrag erfasst eine andere Person.',
            $purchase->ordered_by_id === $user->id && $received->exists() => 'Sie haben beim Lieferanten bestellt und eine Lieferung erfasst. Den Rechnungsbetrag erfasst eine andere Person.',
            default => null,
        };
    }

    /**
     * Bestellte Positionen eines Budgets, ohne die ganz stornierten.
     *
     * @return Collection<int, PurchaseOrderItem>
     */
    public static function linesOf(PurchaseOrder $purchase, string $budgetId): Collection
    {
        return $purchase->items()->whereHas('orderItem', fn (Builder $q): Builder => $q->whereColumn('cancelled_quantity', '<', 'quantity')->whereHas('order', fn (Builder $o): Builder => $o->where('budget_id', $budgetId)))
            ->with(['orderItem', 'receipts'])->get();
    }

    /**
     * Verlangt der neue Preis eine neue Freigabe, wird nicht bestellt.
     *
     * @param  array<string, int>  $prices
     */
    private static function assertWithinApproval(Order $order, array $prices): void
    {
        $approved = $order->totalCents();
        $actual = (int) $order->items->sum(fn (OrderItem $item): int => $item->activeQuantity() * ($prices[$item->id] ?? $item->purchase->unit_price_cents ?? $item->unit_price_cents));
        $rise = $actual - $approved;
        if ($rise > InstanceSettings::limit('price_rise_cents') && $rise * 100 > $approved * InstanceSettings::limit('price_rise_percent')) {
            throw ValidationException::withMessages(['items' => "Bestellung {$order->number} wird CHF ".number_format($rise / 100, 2, '.', '’').' teurer als freigegeben. Bitte geben Sie den neuen Preis zuerst zur Freigabe.']);
        }
    }

    private static function lockOrder(string $id): Order
    {
        return self::lockOrders([$id])->first() ?? abort(404);
    }

    /**
     * @param  array<string>  $ids
     * @return Collection<int, Order>
     */
    private static function lockOrders(array $ids): Collection
    {
        // zuerst die Budgets wie bei der Freigabe, damit sich Einkauf und Freigabe nicht gegenseitig sperren
        Budget::query()->whereIn('id', Order::query()->whereKey($ids)->select('budget_id'))->orderBy('id')->lockForUpdate()->get('id');

        return Order::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->load(['items.purchase.receipts', 'items.purchase.orderItem', 'decisions']);
    }

    /** Zustand aus den Positionen: storniert, abgeschlossen, geliefert, teilweise geliefert, bestellt oder freigegeben. */
    private static function refreshStatus(Order $order): void
    {
        $items = $order->items()->with(['purchase.receipts', 'purchase.orderItem', 'purchase.purchaseOrder.invoices'])->get()->filter(fn (OrderItem $item): bool => $item->activeQuantity() > 0);
        $received = fn (OrderItem $item): int => $item->purchase?->receivedQuantity() ?? 0;
        $status = match (true) {
            $items->isEmpty() => OrderStatus::Cancelled,
            $items->every(fn (OrderItem $item): bool => $item->purchase?->purchaseOrder->invoices->contains('budget_id', $order->budget_id) === true) => OrderStatus::Closed,
            $items->every(fn (OrderItem $item): bool => $received($item) === $item->activeQuantity()) => OrderStatus::Received,
            $items->contains(fn (OrderItem $item): bool => $received($item) > 0) => OrderStatus::PartiallyReceived,
            $items->every(fn (OrderItem $item): bool => $item->purchase !== null) => OrderStatus::Ordered,
            default => OrderStatus::Approved,
        };
        $order->update(['status' => $status, 'closed_at' => $status === OrderStatus::Closed ? $order->closed_at ?? now() : null]);
    }
}
