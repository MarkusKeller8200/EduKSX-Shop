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
 * Rechnungsbetrag einer Bestellung beim Lieferanten, je Budget einer; ohne Datei.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $purchase_order_id
 * @property string $budget_id
 * @property string $invoice_number
 * @property string $invoiced_on
 * @property int $amount_cents
 * @property int $lock_version
 * @property string|null $created_by_id
 * @property string|null $updated_by_id
 * @property-read PurchaseOrder $purchaseOrder
 * @property-read Budget $budget
 */
class SupplierInvoice extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['lock_version' => 1];

    /** @return BelongsTo<PurchaseOrder, $this> */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    /** @return BelongsTo<Budget, $this> */
    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }
}
