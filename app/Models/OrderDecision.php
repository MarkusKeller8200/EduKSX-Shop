<?php

namespace App\Models;

use App\Enums\Decision;
use App\Enums\DecisionLevel;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksAuthor;
use Carbon\CarbonImmutable;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Entscheid zu einer Bestellung. Er wird nur angelegt; danach lässt sich höchstens der Grund leeren.
 * Der Betrag ist der von damals.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $order_id
 * @property DecisionLevel $level
 * @property Decision $decision
 * @property string|null $decided_by_id
 * @property string|null $reason
 * @property int $amount_cents
 * @property int $round
 * @property CarbonImmutable $created_at
 * @property-read User|null $decider
 */
class OrderDecision extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['round' => 1, 'lock_version' => 1];

    protected function casts(): array
    {
        return ['level' => DecisionLevel::class, 'decision' => Decision::class, 'created_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_id');
    }
}
