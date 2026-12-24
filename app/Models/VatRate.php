<?php

namespace App\Models;

use App\Enums\VatCode;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksAuthor;
use App\Support\LocalDate;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * MWST-Satz mit Gültigkeit in Basispunkten: 810 sind 8,1 Prozent.
 *
 * @property string $id
 * @property string $organization_id
 * @property VatCode $code
 * @property int $rate_basis_points
 * @property string $valid_from
 * @property string|null $valid_until
 * @property int $lock_version
 */
class VatRate extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['lock_version' => 1];

    protected function casts(): array
    {
        return ['code' => VatCode::class];
    }

    /** @return array<string, int> Code → heute gültiger Satz in Basispunkten */
    public static function current(): array
    {
        $today = LocalDate::today();

        return self::query()->where('valid_from', '<=', $today)
            ->where(fn (Builder $q): Builder => $q->whereNull('valid_until')->orWhere('valid_until', '>=', $today))
            ->get()->mapWithKeys(fn (self $rate): array => [$rate->code->value => $rate->rate_basis_points])->all();
    }
}
