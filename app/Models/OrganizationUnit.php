<?php

namespace App\Models;

use App\Enums\UnitType;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksAuthor;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Schulhaus, Fachschaft oder Klasse; befristet hier geführt, bis EduKSX-Connect sie liefert.
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $platform_id
 * @property UnitType $unit_type
 * @property string $name
 * @property string|null $school_year
 * @property int $lock_version
 */
class OrganizationUnit extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['lock_version' => 1];

    protected function casts(): array
    {
        return ['unit_type' => UnitType::class];
    }
}
