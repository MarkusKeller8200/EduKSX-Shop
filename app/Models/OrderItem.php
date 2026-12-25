<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\RecordsSubmittedChanges;
use App\Models\Concerns\TracksAuthor;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Position einer Bestellung. Name, Preis und MWST-Satz sind ein Abbild vom Einreichen. Bei einer Klassenbestellung folgt
 * die Menge aus Stück je Kind, Anzahl und Reserve. Ohne MWST-Satz ist ein freier Wunsch noch nicht ergänzt.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $order_id
 * @property string|null $product_id
 * @property string $name
 * @property int $quantity
 * @property int $cancelled_quantity
 * @property int|null $per_pupil
 * @property int|null $spare_quantity
 * @property int $unit_price_cents
 * @property int|null $vat_rate_basis_points
 * @property bool $is_free_request
 * @property int $lock_version
 * @property-read Order $order
 * @property-read Product|null $product
 * @property-read PurchaseOrderItem|null $purchase
 */
class OrderItem extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsSubmittedChanges, TracksAuthor;

    public const int MAX_QUANTITY = 10_000;

    protected $guarded = [];

    protected $attributes = ['is_free_request' => false, 'cancelled_quantity' => 0, 'lock_version' => 1];

    protected function isDraftOnly(): bool
    {
        return Order::query()->withoutGlobalScopes()->whereKey($this->order_id)->where('status', OrderStatus::Draft)->exists();
    }

    protected function casts(): array
    {
        return ['is_free_request' => 'boolean'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return HasOne<PurchaseOrderItem, $this> */
    public function purchase(): HasOne
    {
        return $this->hasOne(PurchaseOrderItem::class);
    }

    public function activeQuantity(): int
    {
        return $this->quantity - $this->cancelled_quantity;
    }

    public function isOpenRequest(): bool
    {
        return $this->is_free_request && $this->vat_rate_basis_points === null;
    }
}
