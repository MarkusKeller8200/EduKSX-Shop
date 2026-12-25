<?php

namespace App\Orders;

use App\Enums\OrderStatus;
use App\Models\Budget;
use App\Models\Order;

/**
 * Stand eines Budgets, immer aus den Bestellungen berechnet (KONZEPT-SHOP Kapitel 5). Verbraucht ist erst, was mit
 * Rechnungsbetrag abgeschlossen ist; bis der Einkauf (#26) da ist, bleibt der Wert bei null.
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
        $sums = [];
        $rows = Order::query()->join('order_items as i', 'i.order_id', '=', 'orders.id')->whereIn('orders.budget_id', $budgets->pluck('id'))
            ->whereIn('orders.status', [OrderStatus::Submitted, OrderStatus::Approved])
            ->groupBy('orders.budget_id', 'orders.status')->toBase()
            ->selectRaw('orders.budget_id, orders.status, sum(i.quantity::bigint * i.unit_price_cents) as total')->get();
        foreach ($rows as $row) {
            $sums[$row->budget_id][$row->status] = (int) $row->total;
        }

        return $budgets->mapWithKeys(fn (Budget $budget): array => [$budget->id => new self(
            $budget->amount_cents, $sums[$budget->id][OrderStatus::Submitted->value] ?? 0, $sums[$budget->id][OrderStatus::Approved->value] ?? 0, 0,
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
