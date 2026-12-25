<?php

namespace App\Http\Controllers\Orders;

use App\Enums\ApprovalLevel;
use App\Enums\OrderStatus;
use App\Enums\UnitType;
use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\BudgetApprover;
use App\Models\Order;
use App\Models\OrderDecision;
use App\Models\OrderItem;
use App\Models\OrganizationUnit;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use App\Orders\BudgetState;
use App\Orders\Ordering;
use App\Orders\Purchasing;
use App\Support\LocalDate;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Warenkorb und «Meine Bestellungen»: jede Person sieht und ändert nur die eigenen (KONZEPT-SHOP Kapitel 4). */
class OrdersController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('bestellungen/liste', [
            'orders' => Order::query()->ownedBy($this->me())->where('status', '<>', OrderStatus::Draft)->with(['items', 'budget:id,name', 'classUnit:id,name'])
                ->orderByDesc('submitted_at')->orderByDesc('id')->get()
                ->map(fn (Order $order): array => [
                    'id' => $order->id,
                    'number' => $order->number,
                    'submitted_on' => $this->localDay($order),
                    'summary' => $order->items->pluck('name')->implode(', '),
                    'budget' => $order->budget?->name,
                    'class' => $order->classUnit?->name,
                    'total_cents' => $order->totalCents(),
                    'status' => $order->status->value,
                    'status_label' => $order->status->label(),
                ])->all(),
        ]);
    }

    public function cart(): Response
    {
        return $this->page(Ordering::cart($this->me()));
    }

    public function show(string $id): Response
    {
        return $this->page(Order::query()->ownedBy($this->me())->findOrFail($id));
    }

    /** Klasse und Anzahl; daraus rechnet der Server die Mengen. */
    public function updateClass(Request $request, string $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id): void {
            $order = $this->editable($id, $request);
            $data = $request->validate([
                'class_unit_id' => ['nullable', $this->unit(UnitType::SchoolClass, 'Bitte eine Klasse wählen.')],
                'pupil_count' => ['nullable', 'required_with:class_unit_id', 'integer', 'between:1,500'],
            ], [], ['class_unit_id' => 'Klasse', 'pupil_count' => 'Anzahl Kinder']);
            Ordering::setClass($order, $data['class_unit_id'] ?? null, isset($data['pupil_count']) ? (int) $data['pupil_count'] : null);
        });

        return back()->with('status', 'Mengen angepasst.');
    }

    /** Budget, Lieferort und Begründung speichern, mit `submit` gleich einreichen. */
    public function update(Request $request, string $id): RedirectResponse
    {
        $isSubmit = $request->boolean('submit');
        $order = DB::transaction(function () use ($request, $id, $isSubmit): Order {
            $order = $this->editable($id, $request);
            $required = $isSubmit || $order->status !== OrderStatus::Draft ? 'required' : 'nullable';
            $data = $request->validate([
                'budget_id' => [$required, 'bail', 'uuid', function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $this->openBudgets()->whereKey($value)->exists()) {
                        $fail('Dieses Budget gilt heute nicht. Bitte ein anderes wählen.');
                    }
                }],
                'delivery_unit_id' => [$required, 'bail', $this->unit(UnitType::SchoolHouse, 'Bitte ein Schulhaus wählen.')],
                'reason' => [$required, 'string', 'max:500'],
            ], [], ['budget_id' => 'Budget', 'delivery_unit_id' => 'Lieferort', 'reason' => 'Begründung']);
            $order->update($data);
            if ($isSubmit) {
                Ordering::submit($order, $request->integer('total_cents'));
            }

            return $order;
        });
        if (! $isSubmit) {
            return back()->with('status', 'Angaben gespeichert.');
        }

        return redirect()->route('orders.show', $order->id)->with('status', $order->status === OrderStatus::Completing
            ? "Bestellung {$order->number} eingereicht. Der Einkauf ergänzt zuerst Ihren freien Wunsch."
            : "Bestellung {$order->number} eingereicht. Sie wartet auf die Freigabe.");
    }

    public function withdraw(string $id): RedirectResponse
    {
        DB::transaction(fn () => Ordering::own($this->me(), $id, fn (OrderStatus $status): bool => $status->isWithdrawable())->update(['status' => OrderStatus::Withdrawn]));

        return redirect()->route('orders.show', $id)->with('status', 'Bestellung zurückgezogen.');
    }

    /** Lieferung einer eigenen Bestellung bestätigen, ganz oder in Teilen. */
    public function receive(Request $request, string $id): RedirectResponse
    {
        [$quantities, $receivedOn] = $this->delivery($request);
        $me = $this->me();
        $mine = PurchaseOrderItem::query()->whereHas('orderItem', fn (Builder $q): Builder => $q->where('order_id', $id)->whereHas('order', fn (Builder $o): Builder => $o->ownedBy($me)));
        Purchasing::receive($me, $mine, $quantities, $receivedOn);

        return redirect()->route('orders.show', $id)->with('status', 'Lieferung bestätigt.');
    }

    public function reorder(string $id): RedirectResponse
    {
        $order = Order::query()->ownedBy($this->me())->where('status', '<>', OrderStatus::Draft)->findOrFail($id);
        $missing = DB::transaction(fn (): int => Ordering::reorder($order, $this->me()));

        return redirect()->route('cart')->with('status', 'In den Warenkorb übernommen, mit den heutigen Preisen.'.($missing === 0 ? '' : " {$missing} Artikel gibt es nicht mehr."));
    }

    /** Warenkorb leeren. Eine eingereichte Bestellung lässt sich zurückziehen, aber nicht löschen. */
    public function destroy(): RedirectResponse
    {
        DB::transaction(function (): void {
            $cart = Ordering::cart($this->me());
            if ($cart !== null) {
                $cart = Ordering::own($this->me(), $cart->id, fn (OrderStatus $status): bool => $status === OrderStatus::Draft);
                $cart->items()->get()->each(fn (OrderItem $item) => $item->delete());
                $cart->delete();
            }
        });

        return redirect()->route('cart')->with('status', 'Warenkorb geleert.');
    }

    private function editable(string $id, Request $request): Order
    {
        $order = Ordering::own($this->me(), $id, fn (OrderStatus $status): bool => $status->isEditable());
        $order->assertLockVersion($request->input('lock_version'));

        return $order;
    }

    private function page(?Order $order): Response
    {
        $isEditable = $order === null || $order->status->isEditable();
        $gone = $order !== null && $isEditable ? Ordering::refresh($order) : [];
        $order?->loadMissing(['items', 'items.purchase.receipts', 'items.purchase.orderItem', 'budget.unit', 'deliveryUnit', 'classUnit', 'decisions']);

        return Inertia::render('bestellungen/bestellung', [
            'order' => $order === null ? null : [
                ...$order->only(['id', 'number', 'budget_id', 'delivery_unit_id', 'class_unit_id', 'pupil_count', 'reason', 'lock_version']),
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'submitted_on' => $this->localDay($order),
                'budget' => $order->budget === null ? null : $this->budgetLabel($order->budget),
                'delivery' => $order->deliveryUnit?->name,
                'class' => $order->classUnit === null ? null : "{$order->classUnit->name} ({$order->classUnit->school_year})",
                'total_cents' => $order->totalCents(),
                'cancel_reason' => $order->cancel_reason,
                'can_withdraw' => $order->status->isWithdrawable(),
            ],
            'items' => $order === null ? [] : $order->items->map(fn (OrderItem $item): array => [
                ...$item->only(['id', 'name', 'quantity', 'per_pupil', 'spare_quantity', 'unit_price_cents', 'vat_rate_basis_points', 'is_free_request', 'cancelled_quantity', 'lock_version']),
                'is_open' => $item->isOpenRequest(),
                'purchase_id' => $item->purchase?->id,
                'received_quantity' => $item->purchase?->receivedQuantity() ?? 0,
                'is_gone' => in_array($item->name, $gone, true) && ! $item->is_free_request,
            ])->all(),
            'questions' => $order === null ? [] : $order->decisions->map(fn (OrderDecision $decision): array => [
                'id' => $decision->id,
                'from' => $decision->level->label(),
                'decision' => $decision->decision->value,
                'decision_label' => $decision->decision->label(),
                'reason' => $decision->reason,
                'decided_on' => $decision->created_at->setTimezone((string) config('shop.timezone'))->toDateString(),
            ])->all(),
            'isEditable' => $isEditable,
            'today' => LocalDate::today(),
            'budgets' => $isEditable ? $this->budgets($this->me(), $order?->totalCents() ?? 0) : [],
            'houses' => $isEditable ? $this->units(UnitType::SchoolHouse) : [],
            'classes' => $isEditable ? $this->units(UnitType::SchoolClass) : [],
        ]);
    }

    /**
     * Budgets, die heute gelten, ohne Kredit; dazu, wer freigibt (KONZEPT-SHOP Kapitel 2), ohne die eigene Person (SH6).
     *
     * Ob das Budget reicht, steht nur als Ja oder Nein da (SH9).
     *
     * @return list<array{value: string, label: string, approvers: list<string>, is_short: bool}>
     */
    private function budgets(User $me, int $totalCents): array
    {
        $current = BudgetApprover::query()->current()->where('user_id', '<>', $me->id)->with('user:id,organization_id,name')->get()->groupBy('budget_id');

        $budgets = $this->openBudgets()->with('unit:id,name,unit_type')->orderBy('name')->get();
        $states = BudgetState::all($budgets);

        return array_values($budgets->map(function (Budget $budget) use ($current, $states, $totalCents): array {
            $approvers = $current->get($budget->id) ?? collect();
            // Fehlt die erste Stufe, entscheidet die zweite (SH7)
            $first = $approvers->filter(fn (BudgetApprover $a): bool => $a->level === ApprovalLevel::First);

            return [
                'value' => $budget->id,
                'label' => $this->budgetLabel($budget),
                'approvers' => array_values(($first->isEmpty() ? $approvers : $first)->map(fn (BudgetApprover $a): string => $a->user->name)->unique()->sort()->all()),
                'is_short' => $totalCents > $states[$budget->id]->available(),
            ];
        })->all());
    }

    /** @return Builder<Budget> */
    private function openBudgets(): Builder
    {
        $today = LocalDate::today();

        return Budget::query()->where('valid_from', '<=', $today)->where('valid_until', '>=', $today);
    }

    private function budgetLabel(Budget $budget): string
    {
        return "{$budget->name} ({$budget->unit->unit_type->label()} {$budget->unit->name})";
    }

    /** @return list<array{value: string, label: string}> */
    private function units(UnitType $type): array
    {
        return array_values(OrganizationUnit::query()->where('unit_type', $type)->orderByDesc('school_year')->orderBy('name')->get()
            ->map(fn (OrganizationUnit $unit): array => ['value' => $unit->id, 'label' => $unit->school_year === null ? $unit->name : "{$unit->name} ({$unit->school_year})"])->all());
    }

    private function unit(UnitType $type, string $message): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($type, $message): void {
            if (! is_string($value) || ! str($value)->isUuid() || ! OrganizationUnit::query()->whereKey($value)->where('unit_type', $type)->exists()) {
                $fail($message);
            }
        };
    }

    private function localDay(Order $order): ?string
    {
        return $order->submitted_at?->setTimezone((string) config('shop.timezone'))->toDateString();
    }
}
