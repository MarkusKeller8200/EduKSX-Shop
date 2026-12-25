<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\RecordsSubmittedChanges;
use App\Models\Concerns\TracksAuthor;
use Carbon\CarbonImmutable;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bestellung einer Person. Der Entwurf ist ihr Warenkorb, davon gibt es höchstens einen. Geändert wird sie über
 * App\Orders\Ordering, das die Zeile sperrt und den Zustand prüft.
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $number
 * @property string|null $requested_by_id
 * @property string|null $budget_id
 * @property string|null $delivery_unit_id
 * @property string|null $class_unit_id
 * @property int|null $pupil_count
 * @property string|null $reason
 * @property OrderStatus $status
 * @property CarbonImmutable|null $submitted_at
 * @property int $round
 * @property CarbonImmutable|null $awaiting_since
 * @property string|null $cancel_reason
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable|null $voucher_filed_at
 * @property int $lock_version
 * @property-read User|null $requester
 * @property-read Budget|null $budget
 * @property-read OrganizationUnit|null $deliveryUnit
 * @property-read OrganizationUnit|null $classUnit
 * @property-read Collection<int, OrderItem> $items
 * @property-read Collection<int, OrderDecision> $decisions
 */
class Order extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsSubmittedChanges, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['status' => 'draft', 'round' => 1, 'lock_version' => 1];

    protected function isDraftOnly(): bool
    {
        return $this->status === OrderStatus::Draft && in_array($this->getOriginal('status'), [null, OrderStatus::Draft], true);
    }

    protected function casts(): array
    {
        return ['status' => OrderStatus::class, 'submitted_at' => 'immutable_datetime', 'awaiting_since' => 'immutable_datetime', 'closed_at' => 'immutable_datetime', 'voucher_filed_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    /** @return BelongsTo<Budget, $this> */
    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    /** @return BelongsTo<OrganizationUnit, $this> */
    public function deliveryUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class, 'delivery_unit_id');
    }

    /** @return BelongsTo<OrganizationUnit, $this> */
    public function classUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class, 'class_unit_id');
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('created_at')->orderBy('id');
    }

    /** @return HasMany<OrderDecision, $this> */
    public function decisions(): HasMany
    {
        return $this->hasMany(OrderDecision::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * Nur die eigenen: Für alle anderen gibt es die Bestellung hier nicht.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ownedBy(Builder $query, User $user): void
    {
        $query->where('requested_by_id', $user->id);
    }

    /** Betrag ohne Storniertes, zum freigegebenen Preis. */
    public function totalCents(): int
    {
        return (int) $this->items->sum(fn (OrderItem $item): int => $item->activeQuantity() * $item->unit_price_cents);
    }

    /** Freier Wunsch, zu dem der Einkauf Artikel und Preis noch nicht ergänzt hat. */
    public function hasOpenRequests(): bool
    {
        return $this->items->contains(fn (OrderItem $item): bool => $item->isOpenRequest());
    }
}
