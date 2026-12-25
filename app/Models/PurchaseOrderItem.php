<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksAuthor;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bestellte Position mit dem Preis des Lieferanten. Jede Position einer Bestellung steht höchstens einmal hier.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $purchase_order_id
 * @property string $order_item_id
 * @property int $quantity
 * @property int $unit_price_cents
 * @property int $lock_version
 * @property-read PurchaseOrder $purchaseOrder
 * @property-read OrderItem $orderItem
 * @property-read Collection<int, GoodsReceipt> $receipts
 */
class PurchaseOrderItem extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['lock_version' => 1];

    /** @return BelongsTo<PurchaseOrder, $this> */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /** @return HasMany<GoodsReceipt, $this> */
    public function receipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class)->orderBy('created_at')->orderBy('id');
    }

    /** Bestellt und nicht storniert. */
    public function activeQuantity(): int
    {
        return $this->orderItem->activeQuantity();
    }

    public function receivedQuantity(): int
    {
        return (int) $this->receipts->sum('quantity');
    }

    public function openQuantity(): int
    {
        return $this->activeQuantity() - $this->receivedQuantity();
    }
}
