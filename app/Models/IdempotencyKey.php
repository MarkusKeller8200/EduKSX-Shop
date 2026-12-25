<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksAuthor;
use Carbon\CarbonImmutable;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Schlüssel einer Anfrage an die API mit der Antwort darauf (App\Api\Idempotency). Ohne Antwort wurde inzwischen ein
 * Freitext der Bestellung entfernt; dann gilt der heutige Stand.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $user_id
 * @property string $operation
 * @property string $key
 * @property string $fingerprint
 * @property string $order_id
 * @property array<string, mixed>|null $response
 * @property CarbonImmutable $created_at
 * @property-read Order $order
 */
class IdempotencyKey extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['lock_version' => 1];

    protected function casts(): array
    {
        return ['response' => 'array'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
