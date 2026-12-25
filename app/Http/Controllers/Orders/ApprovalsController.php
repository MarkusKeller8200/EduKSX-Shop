<?php

namespace App\Http\Controllers\Orders;

use App\Enums\Decision;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderDecision;
use App\Models\OrderItem;
use App\Models\User;
use App\Orders\Approvals;
use App\Orders\BudgetState;
use App\Orders\Ordering;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Freigaben für die Budgets, für die eine Person heute zuständig ist (KONZEPT-SHOP Kapitel 4). */
class ApprovalsController extends Controller
{
    private const int PER_PAGE = 25;

    public function index(): Response
    {
        $me = $this->me();
        $with = ['items', 'decisions', 'budget.approvers.user', 'requester:id,organization_id,name'];
        $earlier = Approvals::visibleTo($me)->where('status', '<>', OrderStatus::Submitted)->with($with)->orderByDesc('submitted_at')->orderByDesc('id')->paginate(self::PER_PAGE, pageName: 'seite');

        return Inertia::render('freigaben/liste', [
            'open' => Approvals::visibleTo($me)->where('status', OrderStatus::Submitted)->with($with)->orderBy('awaiting_since')->orderBy('id')->get()->map(fn (Order $order): array => $this->row($order, $me))->all(),
            'earlier' => array_map(fn (Order $order): array => $this->row($order, $me), $earlier->items()),
            'page' => $earlier->currentPage(),
            'pageCount' => $earlier->lastPage(),
            'overdueDays' => Approvals::OVERDUE_WORKING_DAYS,
        ]);
    }

    public function show(string $id): Response
    {
        $me = $this->me();
        $order = Approvals::visibleTo($me)->with(['items', 'decisions.decider:id,organization_id,name', 'budget.approvers.user', 'budget.unit', 'requester:id,organization_id,name', 'deliveryUnit', 'classUnit'])->findOrFail($id);
        $budget = $order->budget ?? abort(404);
        $state = BudgetState::of($budget);

        return Inertia::render('freigaben/freigabe', [
            'order' => [
                ...$order->only(['id', 'number', 'pupil_count', 'reason', 'lock_version']),
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'requester' => $order->requester?->name,
                'submitted_on' => $this->day($order->submitted_at),
                'delivery' => $order->deliveryUnit?->name,
                'class' => $order->classUnit?->name,
                'total_cents' => $order->totalCents(),
                'cancel_reason' => $order->cancel_reason,
            ],
            'items' => $order->items->map(fn (OrderItem $item): array => $item->only(['id', 'name', 'quantity', 'unit_price_cents', 'vat_rate_basis_points', 'is_free_request', 'cancelled_quantity']))->all(),
            'decisions' => $order->decisions->map(fn (OrderDecision $decision): array => [
                'id' => $decision->id,
                'from' => $decision->level->label(),
                'name' => $decision->decider?->name,
                'decision' => $decision->decision->value,
                'decision_label' => $decision->decision->label(),
                'reason' => $decision->reason,
                'decided_on' => $this->day($decision->created_at),
            ])->all(),
            'budget' => ['name' => "{$budget->name} ({$budget->unit->unit_type->label()} {$budget->unit->name})", ...$state->props()],
            'isMyTurn' => Approvals::isTurnOf($me, $order),
            'isMissingApprover' => $order->status === OrderStatus::Submitted && Approvals::nextApprovers($order) === [],
            'needsSecond' => Approvals::firstApproval($order) === null && Approvals::needsSecond($order, $state),
            'exceeds' => $order->status === OrderStatus::Submitted && Approvals::exceeds($order, $state),
        ]);
    }

    public function decide(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::enum(Decision::class)],
            'reason' => ['nullable', 'required_unless:decision,'.Decision::Approved->value, 'string', 'max:500'],
            'lock_version' => ['required', 'integer'],
        ], ['reason.required_unless' => 'Bitte schreiben Sie einen Grund.'], ['decision' => 'Entscheid', 'reason' => 'Grund']);
        $order = Approvals::decide($this->me(), $id, Decision::from($data['decision']), $data['reason'] ?? null, (int) $data['lock_version']);

        return redirect()->route('approvals')->with('status', "Bestellung {$order->number}: ".match ($order->status) {
            OrderStatus::Submitted => 'Ihre Freigabe ist erfasst. Jetzt entscheidet eine zweite Person.',
            OrderStatus::Approved => 'freigegeben.',
            OrderStatus::Rejected => 'abgelehnt.',
            default => 'Rückfrage gestellt.',
        });
    }

    /** Freitext über die Bestellnummer entfernen, in jedem Zustand und ohne die Bestellung zu zeigen. */
    public function eraseText(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'number' => ['required', 'string', 'max:20'],
            'text' => ['required', Rule::in(Ordering::TEXTS)],
        ], [], ['number' => 'Bestellnummer', 'text' => 'Welcher Text?']);
        Ordering::eraseText($this->me(), trim($data['number']), $data['text']);

        return redirect()->route('approvals')->with('status', 'Der Text ist entfernt.');
    }

    /** @return array<string, mixed> */
    private function row(Order $order, User $me): array
    {
        return [
            'id' => $order->id,
            'number' => $order->number,
            'requester' => $order->requester?->name,
            'budget' => $order->budget?->name,
            'submitted_on' => $this->day($order->submitted_at),
            'total_cents' => $order->totalCents(),
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'is_my_turn' => Approvals::isTurnOf($me, $order),
            'is_overdue' => Approvals::isOverdue($order),
        ];
    }

    private function day(?CarbonImmutable $time): ?string
    {
        return $time?->setTimezone((string) config('shop.timezone'))->toDateString();
    }
}
