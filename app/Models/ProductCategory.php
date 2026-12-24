<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksAuthor;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Kategorie des Katalogs, höchstens zwei Ebenen. Der Name ist je Schule eindeutig, damit der Import sie findet.
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $parent_id
 * @property string $name
 * @property int $position
 * @property int $lock_version
 */
class ProductCategory extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['position' => 0, 'lock_version' => 1];

    /** @return list<array{id: string, name: string, parent_id: string|null, position: int, lock_version: int, path: string}> Hauptkategorien mit ihren Unterkategorien */
    public static function tree(): array
    {
        $groups = self::query()->orderBy('position')->orderBy('name')->get()->groupBy(fn (self $category): string => $category->parent_id ?? '');
        $out = [];
        foreach ($groups->get('') ?? [] as $parent) {
            $out[] = $parent->entry($parent->name);
            foreach ($groups->get($parent->id) ?? [] as $child) {
                $out[] = $child->entry("{$parent->name} › {$child->name}");
            }
        }

        return $out;
    }

    /** @return array{id: string, name: string, parent_id: string|null, position: int, lock_version: int, path: string} */
    private function entry(string $path): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'parent_id' => $this->parent_id, 'position' => $this->position, 'lock_version' => $this->lock_version, 'path' => $path];
    }
}
