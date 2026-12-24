<?php

namespace App\Catalog;

use App\Enums\ProductType;
use App\Enums\VatCode;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Support\Decimal;
use App\Support\LocalDate;
use Carbon\CarbonImmutable;
use EduKSX\Core\Spreadsheet\SpreadsheetException;
use EduKSX\Core\Spreadsheet\SpreadsheetReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Artikel aus CSV oder Excel. Ein Artikel wird an Lieferant und Artikelnummer wiedererkannt. Die Datei wird nie
 * gespeichert: Beim Übernehmen kommt sie nochmals und wird neu geprüft; der Prüfwert zeigt, ob seit der Vorschau
 * etwas geändert hat.
 *
 * @phpstan-type Change array{field: string, old: string, new: string}
 * @phpstan-type Row array{number: int, article_number: string, name: string, columns: array<string, mixed>, product: Product|null, changes: list<Change>}
 * @phpstan-type Invalid array{number: int, article_number: string, name: string, errors: list<string>}
 */
final class ProductImport
{
    public const int MAX_ROWS = 2000;

    public const array REQUIRED = [
        'article_number' => 'Artikelnummer',
        'name' => 'Name',
        'supplier' => 'Lieferant',
        'category' => 'Kategorie',
        'product_type' => 'Art',
        'price' => 'Preis inkl. MWST',
        'vat_code' => 'MWST',
    ];

    /** Fehlt eine dieser Spalten, bleibt die Angabe bei bestehenden Artikeln unverändert. */
    public const array OPTIONAL = [
        'description' => 'Beschreibung',
        'price_checked_on' => 'Preis geprüft am',
        'is_active' => 'Aktiv',
    ];

    private const string PENDING = 'neu:';

    /** @var list<Row> */
    public array $created = [];

    /** @var list<Row> */
    public array $updated = [];

    /** @var list<Invalid> */
    public array $invalid = [];

    public int $unchanged = 0;

    /** @var array<string, string> Schlüssel → Name, wird beim Übernehmen angelegt */
    public array $newSuppliers = [];

    /** @var array<string, string> */
    public array $newCategories = [];

    /** @var array<string, string> Schlüssel → ID */
    private array $suppliers;

    /** @var array<string, string> */
    private array $categories;

    /** @var array<string, string> ID → Name, für die Vorschau */
    private array $names;

    /** @var array<string, Product> */
    private array $products;

    private function __construct()
    {
        $suppliers = Supplier::query()->pluck('name', 'id')->all();
        $categories = ProductCategory::query()->pluck('name', 'id')->all();
        $this->suppliers = array_flip(array_map(self::key(...), $suppliers));
        $this->categories = array_flip(array_map(self::key(...), $categories));
        $this->names = $suppliers + $categories;
        $this->products = Product::query()->get()->keyBy(fn (Product $product): string => "{$product->supplier_id}|{$product->article_number}")->all();
    }

    /** @throws SpreadsheetException */
    public static function read(string $path, string $originalName): self
    {
        $columns = self::REQUIRED + self::OPTIONAL;
        ['header' => $header, 'rows' => $rows] = SpreadsheetReader::read($path, $originalName, array_values($columns), self::MAX_ROWS);
        $missing = array_diff(self::REQUIRED, $header);
        if ($missing !== []) {
            throw new SpreadsheetException('Diese Spalten fehlen: '.implode(', ', $missing).'.');
        }

        $import = new self;
        $seen = [];
        foreach ($rows as $i => $cells) {
            $import->add($i + 1, self::values($cells, $columns), $seen);
        }

        return $import;
    }

    public function fingerprint(): string
    {
        return hash('sha256', serialize([
            array_map(fn (array $row): array => [$row['columns'], $row['changes'], $row['product']?->lock_version], [...$this->created, ...$this->updated]),
            $this->invalid, $this->newSuppliers, $this->newCategories,
        ]));
    }

    public function apply(): void
    {
        DB::transaction(function (): void {
            $ids = [];
            foreach ($this->newSuppliers as $key => $name) {
                $ids['supplier_id'][self::PENDING.$key] = Supplier::query()->create(['name' => $name])->id;
            }
            foreach ($this->newCategories as $key => $name) {
                $ids['category_id'][self::PENDING.$key] = ProductCategory::query()->create(['name' => $name])->id;
            }
            foreach ([...$this->created, ...$this->updated] as $row) {
                $columns = $row['columns'];
                foreach (['supplier_id', 'category_id'] as $column) {
                    $columns[$column] = $ids[$column][$columns[$column]] ?? $columns[$column];
                }
                ($row['product'] ?? new Product)->fill($columns)->save();
            }
        });
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, true>  $seen
     */
    private function add(int $number, array $values, array &$seen): void
    {
        $about = ['number' => $number, 'article_number' => Str::limit((string) $values['article_number'], 60), 'name' => Str::limit((string) $values['name'], 160)];
        $rules = array_intersect_key(ProductFields::rules(), $values) + ['supplier' => ['required', 'string', 'max:120'], 'category' => ['required', 'string', 'max:120']];
        $validator = Validator::make($values, $rules, [], self::REQUIRED + self::OPTIONAL);
        if ($validator->fails()) {
            $this->invalid[] = [...$about, 'errors' => array_values($validator->errors()->all())];

            return;
        }

        $supplier = self::key((string) $values['supplier']);
        $id = "{$supplier}|{$values['article_number']}";
        if (isset($seen[$id])) {
            $this->invalid[] = [...$about, 'errors' => ['Dieser Artikel steht schon weiter oben in der Datei.']];

            return;
        }
        $seen[$id] = true;

        $columns = ProductFields::columns(array_diff_key($values, ['supplier' => 1, 'category' => 1]));
        $columns['supplier_id'] = $this->suppliers[$supplier] ?? self::PENDING.$supplier;
        $category = self::key((string) $values['category']);
        $columns['category_id'] = $this->categories[$category] ?? self::PENDING.$category;
        if (! isset($this->suppliers[$supplier])) {
            $this->newSuppliers[$supplier] ??= (string) $values['supplier'];
        }
        if (! isset($this->categories[$category])) {
            $this->newCategories[$category] ??= (string) $values['category'];
        }

        $product = $this->products["{$columns['supplier_id']}|{$columns['article_number']}"] ?? null;
        $row = [...$about, 'columns' => $columns, 'product' => $product, 'changes' => []];
        if ($product === null) {
            $row['columns']['price_checked_on'] ??= LocalDate::today();
            $this->created[] = $row;

            return;
        }

        $draft = (clone $product)->fill($columns);
        if (! $draft->isDirty()) {
            $this->unchanged++;

            return;
        }
        if ($draft->isDirty('price_cents') && ! isset($columns['price_checked_on'])) {
            $row['columns']['price_checked_on'] = LocalDate::today();
            $draft->fill($row['columns']);
        }
        foreach (array_keys($draft->getDirty()) as $column) {
            $row['changes'][] = ['field' => self::label($column), 'old' => $this->show($column, $product->getAttribute($column)), 'new' => $this->show($column, $draft->getAttribute($column))];
        }
        $this->updated[] = $row;
    }

    private static function label(string $column): string
    {
        return (self::REQUIRED + self::OPTIONAL)[match ($column) {
            'category_id' => 'category',
            'supplier_id' => 'supplier',
            'price_cents' => 'price',
            default => $column,
        }];
    }

    private function show(string $column, mixed $value): string
    {
        return match (true) {
            $value === null => 'leer',
            $value instanceof ProductType, $value instanceof VatCode => $value->label(),
            is_bool($value) => $value ? 'ja' : 'nein',
            $column === 'price_cents' => 'CHF '.Decimal::fromHundredths((int) $value),
            $column === 'price_checked_on' => CarbonImmutable::parse((string) $value)->format('d.m.Y'),
            $column === 'category_id' => $this->names[$value] ?? $this->newCategories[Str::after((string) $value, self::PENDING)] ?? '',
            default => (string) $value,
        };
    }

    /**
     * Zellen der Datei als Werte des Formulars. Was sich nicht deuten lässt, bleibt stehen und fällt bei der Prüfung auf.
     *
     * @param  array<string, string>  $cells
     * @param  array<string, string>  $columns
     * @return array<string, mixed>
     */
    private static function values(array $cells, array $columns): array
    {
        $values = [];
        foreach ($columns as $key => $title) {
            if (! array_key_exists($title, $cells)) {
                continue;
            }
            $cell = $cells[$title];
            if ($cell === '' && $key === 'price_checked_on') {
                continue;   // leer heisst: keine Angabe, nicht löschen
            }
            $values[$key] = match ($key) {
                'product_type' => self::enumValue(ProductType::cases(), $cell),
                'vat_code' => self::enumValue(VatCode::cases(), $cell),
                'price_checked_on' => self::date($cell),
                'is_active' => match (Str::lower($cell)) {
                    'ja', '1', '' => true,
                    'nein', '0' => false,
                    default => $cell,
                },
                'description' => $cell === '' ? null : $cell,
                default => $cell,
            };
        }

        return $values;
    }

    /** @param  list<ProductType|VatCode>  $cases */
    private static function enumValue(array $cases, string $cell): string
    {
        foreach ($cases as $case) {
            if (in_array(self::key($cell), [self::key($case->label()), $case->value], true)) {
                return $case->value;
            }
        }

        return $cell;
    }

    /** 24.12.2026, 2026-12-24 oder die Tageszahl, mit der Excel ein Datum speichert. */
    private static function date(string $cell): string
    {
        if (preg_match('/^\d{5}$/', $cell) === 1) {
            return CarbonImmutable::parse('1899-12-30')->addDays((int) $cell)->toDateString();
        }
        if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $cell, $match) === 1) {
            return sprintf('%04d-%02d-%02d', $match[3], $match[2], $match[1]);
        }

        return $cell;
    }

    private static function key(string $name): string
    {
        return Str::lower(Str::squish($name));
    }
}
