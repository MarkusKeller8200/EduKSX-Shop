<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksAuthor;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lieferung oder Teillieferung einer Position.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $purchase_order_item_id
 * @property int $quantity
 * @property string $received_on
 * @property string|null $received_by_id
 * @property int $lock_version
 * @property-read PurchaseOrderItem $purchaseOrderItem
 * @property-read User|null $receivedBy
 */
class GoodsReceipt extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['lock_version' => 1];

    /** @return BelongsTo<PurchaseOrderItem, $this> */
    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    /** @return BelongsTo<User, $this> */
    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_id');
    }
}
