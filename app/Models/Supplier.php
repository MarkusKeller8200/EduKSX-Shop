<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksAuthor;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Lieferant der Schule; `order_email` ist eine Funktionsadresse, keine persönliche.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string|null $website_url
 * @property string|null $customer_number
 * @property string|null $order_email
 * @property bool $is_active
 * @property int $lock_version
 */
class Supplier extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['is_active' => true, 'lock_version' => 1];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
