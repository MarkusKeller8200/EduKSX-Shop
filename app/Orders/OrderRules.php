<?php

namespace App\Orders;

use App\Enums\UnitType;
use App\Models\Budget;
use App\Models\OrganizationUnit;
use App\Models\Product;
use App\Support\LocalDate;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/** Was sich in einer Bestellung wählen lässt; gilt für Oberfläche und API. */
final class OrderRules
{
    /** @return Builder<Budget> */
    public static function openBudgets(): Builder
    {
        $today = LocalDate::today();

        return Budget::query()->where('valid_from', '<=', $today)->where('valid_until', '>=', $today);
    }

    /** @return Builder<Product> Artikel, die heute im Katalog stehen */
    public static function availableProducts(): Builder
    {
        return Product::query()->where('is_active', true)->whereHas('supplier', fn (Builder $q): Builder => $q->where('is_active', true));
    }

    public static function budget(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! str($value)->isUuid() || ! self::openBudgets()->whereKey($value)->exists()) {
                $fail('Dieses Budget gilt heute nicht. Bitte ein anderes wählen.');
            }
        };
    }

    public static function unit(UnitType $type): Closure
    {
        $message = $type === UnitType::SchoolClass ? 'Bitte eine Klasse wählen.' : 'Bitte ein Schulhaus wählen.';

        return function (string $attribute, mixed $value, Closure $fail) use ($type, $message): void {
            if (! is_string($value) || ! str($value)->isUuid() || ! OrganizationUnit::query()->whereKey($value)->where('unit_type', $type)->exists()) {
                $fail($message);
            }
        };
    }
}
