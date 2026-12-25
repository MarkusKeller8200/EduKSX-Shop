<?php

namespace App\Models;

use App\Enums\ApprovalLevel;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksAuthor;
use App\Support\LocalDate;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Zuständigkeit einer Person für ein Budget mit Beginn und Ende, beide Tage eingeschlossen (SH7).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $budget_id
 * @property string $user_id
 * @property ApprovalLevel $level
 * @property string $valid_from
 * @property string $valid_until
 * @property int $lock_version
 * @property-read User $user
 */
class BudgetApprover extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['lock_version' => 1];

    protected function casts(): array
    {
        return ['level' => ApprovalLevel::class];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Wie `current()`, für schon geladene Zuständigkeiten samt Konto. */
    public function isCurrent(): bool
    {
        $today = LocalDate::today();

        return $this->valid_from <= $today && $this->valid_until >= $today && $this->user->isActive();
    }

    /**
     * Heute gültig; Konten, die gesperrt sind, zählen nicht.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function current(Builder $query): void
    {
        $today = LocalDate::today();
        $query->where('valid_from', '<=', $today)
            ->where('valid_until', '>=', $today)
            ->whereHas('user', fn (Builder $q): Builder => $q->whereNull('disabled_at'));
    }
}
