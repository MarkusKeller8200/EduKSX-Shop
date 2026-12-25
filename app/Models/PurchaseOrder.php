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
 * Bestellung beim Lieferanten; fasst Positionen mehrerer Bestellungen zusammen.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $supplier_id
 * @property string $number
 * @property string|null $supplier_reference
 * @property string $ordered_on
 * @property string|null $ordered_by_id
 * @property int $lock_version
 * @property-read Supplier $supplier
 * @property-read User|null $orderedBy
 * @property-read Collection<int, PurchaseOrderItem> $items
 * @property-read Collection<int, SupplierInvoice> $invoices
 */
class PurchaseOrder extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['lock_version' => 1];

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<User, $this> */
    public function orderedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ordered_by_id');
    }

    /** @return HasMany<PurchaseOrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class)->orderBy('created_at')->orderBy('id');
    }

    /** @return HasMany<SupplierInvoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(SupplierInvoice::class)->orderBy('created_at')->orderBy('id');
    }
}
