<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksAuthor;
use App\Support\LocalDate;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Budget eines Schulhauses oder einer Fachschaft für eine Periode, Kredit in Rappen. Der Stand wird aus den
 * Bestellungen berechnet und nie gespeichert (DB-Standard A2).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $unit_id
 * @property string $name
 * @property string|null $account_code
 * @property string $valid_from
 * @property string $valid_until
 * @property int $amount_cents
 * @property int $lock_version
 * @property-read OrganizationUnit $unit
 * @property-read Collection<int, BudgetApprover> $approvers
 */
class Budget extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksAuthor;

    /** So viele Personen braucht ein Budget, damit niemand die eigene Bestellung freigeben muss (SH7). */
    public const int MIN_APPROVERS = 2;

    protected $guarded = [];

    protected $attributes = ['lock_version' => 1];

    /** @return BelongsTo<OrganizationUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class, 'unit_id');
    }

    /** @return HasMany<BudgetApprover, $this> */
    public function approvers(): HasMany
    {
        return $this->hasMany(BudgetApprover::class);
    }

    /** Wer heute oder später zuständig ist, ändert weder Kredit noch Zuständigkeiten (Funktionstrennung). */
    public function involves(User $user): bool
    {
        return $this->approvers()->where('user_id', $user->id)
            ->where(fn (Builder $q): Builder => $q->whereNull('valid_until')->orWhere('valid_until', '>=', LocalDate::today()))->exists();
    }
}
