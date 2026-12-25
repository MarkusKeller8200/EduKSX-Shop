<?php

namespace App\Orders;

use App\Enums\OrderStatus;
use App\Models\Budget;
use App\Models\Order;
use App\Models\SupplierInvoice;
use Illuminate\Database\Query\JoinClause;

/**
 * Stand eines Budgets, immer aus den Bestellungen berechnet (KONZEPT-SHOP Kapitel 5). Verbraucht sind die
 * Rechnungsbeträge; alles Freigegebene ohne Rechnung bleibt reserviert.
 */
final readonly class BudgetState
{
    private function __construct(public int $credit, public int $requested, public int $reserved, public int $spent) {}

    public static function of(Budget $budget): self
    {
        return self::all([$budget])[$budget->id];
    }

    /**
     * @param  iterable<Budget>  $budgets
     * @return array<string, self> Kennung → Stand
     */
    public static function all(iterable $budgets): array
    {
        $budgets = collect($budgets);
        $ids = $budgets->pluck('id');
        // eine Position zählt zum Preis des Lieferanten, sobald bestellt ist, und nicht mehr, sobald der Rechnungsbetrag da ist
        $rows = Order::query()->join('order_items as i', 'i.order_id', '=', 'orders.id')
            ->leftJoin('purchase_order_items as p', 'p.order_item_id', '=', 'i.id')
            ->leftJoin('supplier_invoices as s', fn (JoinClause $join): JoinClause => $join->on('s.purchase_order_id', '=', 'p.purchase_order_id')->on('s.budget_id', '=', 'orders.budget_id'))
            ->whereIn('orders.budget_id', $ids)->whereIn('orders.status', [OrderStatus::Submitted, ...OrderStatus::inPurchasing()])->whereNull('s.id')
            ->groupBy('orders.budget_id')->toBase()
            ->selectRaw("orders.budget_id, (orders.status = 'submitted') as is_requested, sum((i.quantity - i.cancelled_quantity)::bigint * coalesce(p.unit_price_cents, i.unit_price_cents)) as total")
            ->groupByRaw("(orders.status = 'submitted')")->get();
        $sums = [];
        foreach ($rows as $row) {
            $sums[$row->budget_id][$row->is_requested ? 'requested' : 'reserved'] = (int) $row->total;
        }
        $spent = SupplierInvoice::query()->whereIn('budget_id', $ids)->toBase()->groupBy('budget_id')->selectRaw('budget_id, sum(amount_cents) as total')->pluck('total', 'budget_id');

        return $budgets->mapWithKeys(fn (Budget $budget): array => [$budget->id => new self(
            $budget->amount_cents, $sums[$budget->id]['requested'] ?? 0, $sums[$budget->id]['reserved'] ?? 0, (int) ($spent[$budget->id] ?? 0),
        )])->all();
    }

    public function available(): int
    {
        return $this->credit - $this->reserved - $this->spent;
    }

    /** @return array{amount_cents: int, requested_cents: int, reserved_cents: int, spent_cents: int, available_cents: int} */
    public function props(): array
    {
        return ['amount_cents' => $this->credit, 'requested_cents' => $this->requested, 'reserved_cents' => $this->reserved, 'spent_cents' => $this->spent, 'available_cents' => $this->available()];
    }
}
