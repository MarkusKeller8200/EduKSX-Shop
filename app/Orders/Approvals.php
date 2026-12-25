<?php

namespace App\Orders;

use App\Enums\ApprovalLevel;
use App\Enums\Decision;
use App\Enums\DecisionLevel;
use App\Enums\OrderStatus;
use App\Models\Budget;
use App\Models\BudgetApprover;
use App\Models\Order;
use App\Models\OrderDecision;
use App\Models\User;
use App\Support\InstanceSettings;
use App\Support\LocalDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Freigabe in ein oder zwei Stufen (KONZEPT-SHOP SH2, SH6 bis SH9). Entschieden wird immer mit gesperrter Zeile des
 * Budgets: Zwei gleichzeitige Freigaben verplanen nie dasselbe Geld, und eine Zuständigkeit endet nicht dazwischen.
 */
final class Approvals
{
    /** So viele Arbeitstage darf eine Bestellung warten, bis sie als überfällig gilt (SH8). */
    public const int OVERDUE_WORKING_DAYS = 5;

    /**
     * Bestellungen anderer für Budgets, für die die Person heute zuständig ist. Die eigene fehlt immer (SH6).
     *
     * @return Builder<Order>
     */
    public static function visibleTo(User $user): Builder
    {
        return Order::query()->where('requested_by_id', '<>', $user->id)
            ->whereIn('budget_id', self::budgetIds($user))
            ->where(fn (Builder $q): Builder => $q->whereIn('status', [OrderStatus::Submitted, ...OrderStatus::inPurchasing(), OrderStatus::Closed, OrderStatus::Cancelled])
                // eine Rückfrage des Einkaufs oder ein neu gewähltes Budget ist den Zuständigen noch nicht vorgelegt (SH14)
                ->orWhere(fn (Builder $r): Builder => $r->where('status', OrderStatus::Returned)
                    ->whereHas('decisions', fn (Builder $d): Builder => $d->where('decision', Decision::Returned)->whereIn('level', [DecisionLevel::First, DecisionLevel::Second])
                        ->whereColumn('order_decisions.round', 'orders.round')
                        ->whereIn('decided_by_id', BudgetApprover::query()->whereColumn('budget_approvers.budget_id', 'orders.budget_id')->select('user_id'))))
                ->orWhere(fn (Builder $r): Builder => $r->whereIn('status', [OrderStatus::Rejected, OrderStatus::Withdrawn])
                    ->whereHas('decisions', fn (Builder $d): Builder => $d->where('decided_by_id', $user->id))));
    }

    /** Wie viele Bestellungen auf die Person warten. */
    public static function countFor(User $user): int
    {
        return self::visibleTo($user)->where('status', OrderStatus::Submitted)->with(['decisions', 'budget.approvers.user'])->get()
            ->filter(fn (Order $order): bool => self::isTurnOf($user, $order))->count();
    }

    /** Freigabe der ersten Stufe in dieser Runde; nach einer Rückfrage beginnt eine neue. */
    public static function firstApproval(Order $order): ?OrderDecision
    {
        return $order->decisions->first(fn (OrderDecision $d): bool => $d->round === $order->round && $d->level === DecisionLevel::First && $d->decision === Decision::Approved);
    }

    /**
     * Wer als Nächstes entscheiden kann, nie die bestellende Person. Ist für die erste Stufe sonst niemand da,
     * übernimmt die zweite (SH7); die zweite Freigabe gibt immer eine andere Person als die erste (SH6).
     *
     * @return list<string> Kennungen der Konten
     */
    public static function nextApprovers(Order $order): array
    {
        $first = self::firstApproval($order);
        $others = $order->budget?->approvers->filter(fn (BudgetApprover $a): bool => $a->isCurrent() && $a->user_id !== $order->requested_by_id && $a->user_id !== $first?->decided_by_id) ?? collect();
        $ofLevel = fn (ApprovalLevel $level): array => array_values($others->filter(fn (BudgetApprover $a): bool => $a->level === $level)->map(fn (BudgetApprover $a): string => $a->user_id)->unique()->all());
        if ($first !== null) {
            return $ofLevel(ApprovalLevel::Second);
        }

        return $ofLevel(ApprovalLevel::First) ?: $ofLevel(ApprovalLevel::Second);
    }

    public static function isTurnOf(User $user, Order $order): bool
    {
        return $order->status === OrderStatus::Submitted && in_array($user->id, self::nextApprovers($order), true);
    }

    /** Ab der Grenze oder über das verfügbare Budget hinaus braucht es eine zweite Person (SH2, SH9). */
    public static function needsSecond(Order $order, BudgetState $state): bool
    {
        return $order->totalCents() >= InstanceSettings::limit('second_approval_cents') || self::exceeds($order, $state);
    }

    public static function exceeds(Order $order, BudgetState $state): bool
    {
        return $order->totalCents() > $state->available();
    }

    public static function isOverdue(Order $order): bool
    {
        if ($order->status !== OrderStatus::Submitted || $order->awaiting_since === null) {
            return false;
        }
        $since = CarbonImmutable::parse($order->awaiting_since->setTimezone((string) config('shop.timezone'))->toDateString());

        return (int) $since->diffInWeekdays(CarbonImmutable::parse(LocalDate::today())) >= self::OVERDUE_WORKING_DAYS;
    }

    /** Entscheiden; danach ist die Bestellung freigegeben, wartet auf die zweite Person, ist zurück oder abgelehnt. */
    public static function decide(User $user, string $id, Decision $decision, ?string $reason, int $seenVersion): Order
    {
        return DB::transaction(function () use ($user, $id, $decision, $reason, $seenVersion): Order {
            // zuerst das Budget, dann die Bestellung: überall gleich, damit sich zwei Freigaben nicht gegenseitig sperren
            $budgetId = self::visibleTo($user)->whereKey($id)->firstOrFail()->budget_id;
            $budget = Budget::query()->lockForUpdate()->findOrFail($budgetId);
            $order = Ordering::lock(self::visibleTo($user)->whereKey($id)->where('budget_id', $budget->id), fn (OrderStatus $status): bool => $status === OrderStatus::Submitted);
            // entschieden wird genau über das, was die Person gesehen hat
            $order->assertLockVersion($seenVersion);
            $order->load(['items', 'decisions', 'budget.approvers.user']);
            abort_unless(self::isTurnOf($user, $order), 403);

            $level = self::firstApproval($order) === null ? DecisionLevel::First : DecisionLevel::Second;
            if ($decision === Decision::Returned) {
                Ordering::returnToRequester($order, $level, (string) $reason);

                return $order;
            }
            $state = BudgetState::of($budget);
            if ($decision === Decision::Approved && $reason === null && self::exceeds($order, $state)) {
                throw ValidationException::withMessages(['reason' => 'Das Budget reicht nicht. Bitte begründen Sie die Freigabe.']);
            }
            Ordering::record($order, $level, $decision, $reason);
            $order->update(match (true) {
                $decision === Decision::Rejected => ['status' => OrderStatus::Rejected, 'awaiting_since' => null],
                $level === DecisionLevel::First && self::needsSecond($order, $state) => ['awaiting_since' => now()],
                default => ['status' => OrderStatus::Approved, 'awaiting_since' => null],
            });

            return $order;
        });
    }

    /** @return Builder<BudgetApprover> */
    public static function budgetIds(User $user): Builder
    {
        return BudgetApprover::query()->current()->where('user_id', $user->id)->select('budget_id');
    }
}
