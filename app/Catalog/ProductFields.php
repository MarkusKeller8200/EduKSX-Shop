<?php

namespace App\Catalog;

use App\Enums\ProductType;
use App\Enums\VatCode;
use App\Support\Decimal;
use Closure;
use Illuminate\Validation\Rule;

/** Regeln für die Angaben eines Artikels, gleich im Formular und im Import. */
final class ProductFields
{
    private const int MAX_PRICE_CENTS = 100_000_000;

    /** @return array<string, list<mixed>> */
    public static function rules(): array
    {
        return [
            'article_number' => ['required', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'product_type' => ['required', Rule::enum(ProductType::class)],
            'price' => ['required', 'string', self::price(...)],
            'vat_code' => ['required', Rule::enum(VatCode::class)],
            'price_checked_on' => ['nullable', 'date_format:Y-m-d'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * Geprüfte Angaben als Spalten: Der Preis wird zu Rappen.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function columns(array $data): array
    {
        $data['price_cents'] = Decimal::toHundredths((string) $data['price']);
        unset($data['price']);

        return $data;
    }

    private static function price(string $attribute, mixed $value, Closure $fail): void
    {
        $cents = is_string($value) ? Decimal::toHundredths($value) : null;
        if ($cents === null || $cents > self::MAX_PRICE_CENTS) {
            $fail('Bitte einen Preis in Franken eingeben, zum Beispiel 1299.90.');
        }
    }
}
