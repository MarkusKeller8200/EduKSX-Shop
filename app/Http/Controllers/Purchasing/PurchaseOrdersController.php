<?php

namespace App\Http\Controllers\Purchasing;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Orders\OrderItemsController;
use App\Models\Budget;
use App\Models\GoodsReceipt;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Orders\Purchasing;
use App\Orders\PurchasingPdf;
use App\Support\Decimal;
use App\Support\InstanceSettings;
use App\Support\LocalDate;
use EduKSX\Core\Spreadsheet\Download;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Bestellen beim Lieferanten, Lieferung und Rechnungsbetrag (KONZEPT-SHOP Kapitel 2). Der Einkauf sieht weder Begründung
 * noch Klasse; wer bestellt hat, sieht er nur zur Übergabe, bis der Rechnungsbetrag erfasst ist.
 */
class PurchaseOrdersController extends Controller
{
    private const int PER_PAGE = 25;

    public function index(): Response
    {
        $open = Purchasing::openItems()->with(['order.deliveryUnit:id,name', 'product.supplier:id,name'])->orderBy('created_at')->orderBy('id')->get();
        $own = $open->countBy(fn (OrderItem $item): string => $item->product->supplier_id ?? '');
        $purchases = PurchaseOrder::query()->with(['supplier:id,name', 'items.orderItem.order:id,budget_id', 'items.receipts', 'invoices'])->orderByDesc('ordered_on')->orderByDesc('number')->paginate(self::PER_PAGE, pageName: 'seite');

        return Inertia::render('einkauf/bestellungen', [
            'open' => $open->map(fn (OrderItem $item): array => [
                ...$this->item($item),
                'supplier' => $item->product?->supplier->name,
            ])->all(),
            // freie Wünsche haben keinen Lieferanten und lassen sich bei jedem bestellen
            'suppliers' => $open->isEmpty() ? [] : Supplier::query()->where(fn ($q) => $q->whereIn('id', $own->keys()->filter()->all())->when($own->has(''), fn ($w) => $w->orWhere('is_active', true)))->orderBy('name')->get(['id', 'name'])
                ->map(fn (Supplier $supplier): array => ['value' => $supplier->id, 'label' => $own->has($supplier->id) ? "{$supplier->name} ({$own[$supplier->id]} offen)" : $supplier->name])->all(),
            'purchases' => array_map(fn (PurchaseOrder $purchase): array => [
                ...$purchase->only(['id', 'number', 'supplier_reference', 'ordered_on']),
                'supplier' => $purchase->supplier->name,
                'total_cents' => $this->total($purchase),
                'state' => $this->state($purchase),
            ], $purchases->items()),
            'page' => $purchases->currentPage(),
            'pageCount' => $purchases->lastPage(),
        ]);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        $id = $request->query('lieferant');
        abort_unless(is_string($id) && str($id)->isUuid(), 404);
        $supplier = Supplier::query()->findOrFail($id);
        $items = Purchasing::openItemsFor($supplier)->with(['order.deliveryUnit:id,name', 'order.items.purchase', 'product:id,article_number'])->orderBy('order_id')->orderBy('created_at')->orderBy('id')->get();
        if ($items->isEmpty()) {
            return redirect()->route('purchasing.orders')->with('status', 'Bei diesem Lieferanten ist nichts offen.');
        }

        return Inertia::render('einkauf/neu', [
            'supplier' => $supplier->only(['id', 'name', 'website_url', 'customer_number', 'order_email']),
            'items' => $items->map(fn (OrderItem $item): array => [...$this->item($item), 'article_number' => $item->product?->article_number])->all(),
            // je Bestellung, was freigegeben ist und was schon anderswo teurer bestellt wurde (SH12)
            'orders' => $items->map(fn (OrderItem $item): Order => $item->order)->unique('id')->values()->map(fn (Order $order): array => [
                'id' => $order->id,
                'number' => $order->number,
                'approved_cents' => $order->totalCents(),
                'extra_cents' => (int) $order->items->sum(fn (OrderItem $i): int => $i->purchase === null ? 0 : $i->activeQuantity() * ($i->purchase->unit_price_cents - $i->unit_price_cents)),
                'is_untouched' => $order->status === OrderStatus::Approved && $order->items->every(fn (OrderItem $i): bool => $i->purchase === null),
            ])->all(),
            'limits' => ['percent' => InstanceSettings::limit('price_rise_percent'), 'cents' => InstanceSettings::limit('price_rise_cents'), 'tender_cents' => InstanceSettings::limit('tender_hint_cents')],
            'yearCents' => Purchasing::yearTotal($supplier, substr(LocalDate::today(), 0, 4)),
            'today' => LocalDate::today(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'uuid'],
            'ordered_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.LocalDate::today()],
            'supplier_reference' => ['nullable', 'string', 'max:100'],
        ], ['ordered_on.before_or_equal' => 'Das Datum liegt in der Zukunft.'], ['ordered_on' => 'Bestellt am', 'supplier_reference' => 'Nummer des Lieferanten']);
        $purchase = Purchasing::order($this->me(), Supplier::query()->whereKey($data['supplier_id'])->firstOrFail(), $this->prices($request), $data['ordered_on'], $data['supplier_reference'] ?? null);

        return redirect()->route('purchasing.orders.show', $purchase->id)->with('status', "{$purchase->number} erfasst. Laden Sie jetzt das PDF für den Lieferanten, falls Sie nicht in seinem Webshop bestellt haben.");
    }

    public function reprice(Request $request): RedirectResponse
    {
        $id = $request->validate(['order_id' => ['required', 'uuid']])['order_id'];
        $order = Purchasing::reprice($this->me(), $id, $this->prices($request));

        return redirect()->route('purchasing.orders')->with('status', "Bestellung {$order->number} wartet mit den neuen Preisen wieder auf die Freigabe.");
    }

    public function show(string $id): Response
    {
        $purchase = PurchaseOrder::query()->with(['supplier', 'orderedBy:id,organization_id,name', 'items.receipts.receivedBy:id,organization_id,name', 'items.orderItem.product:id,article_number', 'items.orderItem.order' => fn ($q) => $q->with(['deliveryUnit:id,name', 'requester:id,organization_id,name', 'budget.unit', 'decisions'])])->findOrFail($id);
        $total = Purchasing::yearTotal($purchase->supplier, substr($purchase->ordered_on, 0, 4));

        // Namen nur zur Übergabe, bis der Rechnungsbetrag da ist
        $isInvoiced = fn (PurchaseOrderItem $line): bool => $purchase->invoices->contains('budget_id', $line->orderItem->order->budget_id);

        return Inertia::render('einkauf/bestellung', [
            'purchase' => [
                ...$purchase->only(['id', 'number', 'supplier_reference', 'ordered_on', 'lock_version']),
                'supplier' => $purchase->supplier->only(['name', 'website_url', 'customer_number', 'order_email']),
                'ordered_by' => $purchase->orderedBy?->name,
                'total_cents' => $this->total($purchase),
                'state' => $this->state($purchase),
            ],
            'items' => $purchase->items->map(fn (PurchaseOrderItem $line): array => [
                ...$line->only(['id', 'quantity', 'unit_price_cents']),
                'item_id' => $line->order_item_id,
                'name' => $line->orderItem->name,
                'article_number' => $line->orderItem->product?->article_number,
                'order_number' => $line->orderItem->order->number,
                'delivery' => $line->orderItem->order->deliveryUnit?->name,
                'requester' => $line->activeQuantity() === 0 || $isInvoiced($line) ? null : $line->orderItem->order->requester?->name,
                'received_quantity' => $line->receivedQuantity(),
                'cancelled_quantity' => $line->orderItem->cancelled_quantity,
                'open_quantity' => $line->openQuantity(),
            ])->all(),
            'receipts' => $purchase->items->flatMap(fn (PurchaseOrderItem $line): Collection => $line->receipts->map(fn (GoodsReceipt $receipt): array => [
                ...$receipt->only(['id', 'quantity', 'received_on']),
                'name' => $line->orderItem->name,
                'received_by' => $isInvoiced($line) ? null : $receipt->receivedBy?->name,
                'can_undo' => ! $isInvoiced($line),
            ]))->sortBy('received_on')->values()->all(),
            'budgets' => $this->budgets($purchase),
            'isTenderHint' => $total >= InstanceSettings::limit('tender_hint_cents'),
            'yearCents' => $total,
            'today' => LocalDate::today(),
        ]);
    }

    public function pdf(string $id): HttpResponse
    {
        $purchase = PurchaseOrder::query()->findOrFail($id);

        return Download::file(PurchasingPdf::purchaseOrder($purchase), 'application/pdf', "{$purchase->number}.pdf");
    }

    /** Nummer der Auftragsbestätigung nachtragen. */
    public function update(Request $request, string $id): RedirectResponse
    {
        $purchase = PurchaseOrder::query()->findOrFail($id);
        $purchase->assertLockVersion($request->input('lock_version'));
        $purchase->update($request->validate(['supplier_reference' => ['nullable', 'string', 'max:100']], [], ['supplier_reference' => 'Nummer des Lieferanten']));

        return redirect()->route('purchasing.orders.show', $id)->with('status', 'Nummer gespeichert.');
    }

    public function receive(Request $request, string $id): RedirectResponse
    {
        [$quantities, $receivedOn] = $this->delivery($request);
        Purchasing::receive($this->me(), PurchaseOrderItem::query()->where('purchase_order_id', $id), $quantities, $receivedOn);

        return redirect()->route('purchasing.orders.show', $id)->with('status', 'Lieferung erfasst.');
    }

    public function undoReceipt(string $receipt): RedirectResponse
    {
        Purchasing::undoReceipt($receipt);

        return back()->with('status', 'Lieferung zurückgenommen.');
    }

    public function invoice(Request $request, string $id, string $budget): RedirectResponse
    {
        $purchase = PurchaseOrder::query()->findOrFail($id);
        $data = $request->validate([
            'invoice_number' => ['required', 'string', 'max:60'],
            'invoiced_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.LocalDate::today()],
            'amount' => ['bail', 'required', 'string', OrderItemsController::price()],
            'lock_version' => ['nullable', 'integer'],
        ], ['invoiced_on.before_or_equal' => 'Das Datum liegt in der Zukunft.'], ['invoice_number' => 'Rechnungsnummer', 'invoiced_on' => 'Rechnungsdatum', 'amount' => 'Rechnungsbetrag']);
        Purchasing::invoice($this->me(), $purchase, strtolower($budget), ['invoice_number' => $data['invoice_number'], 'invoiced_on' => $data['invoiced_on'], 'amount_cents' => (int) Decimal::toHundredths($data['amount'])], isset($data['lock_version']) ? (int) $data['lock_version'] : null);

        return redirect()->route('purchasing.orders.show', $id)->with('status', 'Rechnungsbetrag gespeichert.');
    }

    public function cancel(Request $request, string $item): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']], [], ['reason' => 'Grund'])['reason'];
        $order = Purchasing::cancel($this->me(), $item, $reason);

        return back()->with('status', "Position storniert. Bestellung {$order->number}: {$order->status->label()}.");
    }

    /** @return array<string, int> */
    private function prices(Request $request): array
    {
        $data = $request->validate([
            'prices' => ['required', 'array', 'max:500'],
            'prices.*' => ['bail', 'required', 'string', OrderItemsController::price()],
        ], ['prices.required' => 'Bitte mindestens eine Position wählen.'], ['prices' => 'Preis', 'prices.*' => 'Preis']);
        abort_unless(array_all(array_keys($data['prices']), fn (int|string $id): bool => str((string) $id)->isUuid()), 404);

        return array_change_key_case(array_map(fn (string $price): int => (int) Decimal::toHundredths($price), $data['prices']));
    }

    /** @return array<string, mixed> */
    private function item(OrderItem $item): array
    {
        return [
            ...$item->only(['id', 'order_id', 'name', 'unit_price_cents']),
            'order_number' => $item->order->number,
            'delivery' => $item->order->deliveryUnit?->name,
            'quantity' => $item->activeQuantity(),
        ];
    }

    private function total(PurchaseOrder $purchase): int
    {
        return (int) $purchase->items->sum(fn (PurchaseOrderItem $line): int => $line->activeQuantity() * $line->unit_price_cents);
    }

    /** @return array{value: string, label: string} */
    private function state(PurchaseOrder $purchase): array
    {
        $active = $purchase->items->filter(fn (PurchaseOrderItem $line): bool => $line->activeQuantity() > 0);
        $status = match (true) {
            $active->isEmpty() => OrderStatus::Cancelled,
            $active->every(fn (PurchaseOrderItem $line): bool => $purchase->invoices->contains('budget_id', $line->orderItem->order->budget_id)) => OrderStatus::Closed,
            $active->every(fn (PurchaseOrderItem $line): bool => $line->openQuantity() === 0) => OrderStatus::Received,
            $active->contains(fn (PurchaseOrderItem $line): bool => $line->receivedQuantity() > 0) => OrderStatus::PartiallyReceived,
            default => OrderStatus::Ordered,
        };

        return ['value' => $status->value, 'label' => $status->label()];
    }

    /** @return list<array<string, mixed>> je Budget der erwartete und der erfasste Rechnungsbetrag */
    private function budgets(PurchaseOrder $purchase): array
    {
        $me = $this->me();
        $lines = $purchase->items->filter(fn (PurchaseOrderItem $line): bool => $line->activeQuantity() > 0);

        return array_values($lines->groupBy(fn (PurchaseOrderItem $line): string => (string) $line->orderItem->order->budget_id)->map(function ($group, string $budgetId) use ($purchase, $me): array {
            /** @var Budget $budget */
            $budget = $group->firstOrFail()->orderItem->order->budget;
            $invoice = $purchase->invoices->first(fn (SupplierInvoice $i): bool => $i->budget_id === $budgetId);

            return [
                'id' => $budgetId,
                'name' => "{$budget->name} ({$budget->unit->unit_type->label()} {$budget->unit->name})",
                'expected_cents' => (int) $group->sum(fn (PurchaseOrderItem $line): int => $line->activeQuantity() * $line->unit_price_cents),
                'invoice' => $invoice?->only(['invoice_number', 'invoiced_on', 'amount_cents', 'lock_version']),
                'block' => Purchasing::invoiceBlock($me, $purchase, $group, $group->map(fn (PurchaseOrderItem $line): Order => $line->orderItem->order)->unique('id')),
            ];
        })->all());
    }
}
