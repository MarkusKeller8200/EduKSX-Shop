<?php

namespace App\Models;

use App\Enums\ProductType;
use App\Enums\VatCode;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksAuthor;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Artikel des Katalogs, Preis in Rappen inkl. MWST. Eindeutig je Lieferant und Artikelnummer.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $supplier_id
 * @property string $category_id
 * @property string $article_number
 * @property string $name
 * @property string|null $description
 * @property ProductType $product_type
 * @property int $price_cents
 * @property VatCode $vat_code
 * @property string|null $price_checked_on
 * @property bool $is_active
 * @property-read Supplier $supplier
 * @property-read ProductCategory $category
 * @property int $lock_version
 */
class Product extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['is_active' => true, 'lock_version' => 1];

    protected function casts(): array
    {
        return ['product_type' => ProductType::class, 'vat_code' => VatCode::class, 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<ProductCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }

    /**
     * Artikel der Kategorie und ihrer Unterkategorien.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inCategory(Builder $query, string $id): void
    {
        $query->whereHas('category', fn (Builder $q): Builder => $q->whereKey($id)->orWhere('parent_id', $id));
    }

    /**
     * Jedes Wort muss in Name, Artikelnummer oder Beschreibung vorkommen.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $search): void
    {
        foreach (preg_split('/\\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $pattern = '%'.addcslashes($word, '\\%_').'%';
            $query->where(fn (Builder $q): Builder => $q->whereLike('name', $pattern)->orWhereLike('article_number', $pattern)->orWhereLike('description', $pattern));
        }
    }
}
