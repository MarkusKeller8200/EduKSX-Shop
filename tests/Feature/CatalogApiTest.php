<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Order;
use App\Models\Organization;
use App\Models\OrganizationUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\User;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Gate;

/** Katalog und Auswahl zum Bestellen über die API (KONZEPT-SHOP Kapitel 7, #37); alle Angaben sind erfunden. */
final class CatalogApiTest extends ShopTestCase
{
    private const array PATHS = ['org/products' => 'products.read', 'org/product-categories' => 'products.read', 'org/units' => 'own_orders.read', 'me/budgets' => 'own_orders.read'];

    public function test_mit_den_gefundenen_kennungen_bestellen(): void
    {
        $this->school();
        $this->actingAs($this->account());
        $product = $this->getJson('/api/v1/org/products?q=KOPF+kh-1')->assertOk()->assertJsonCount(1, 'data')->json('data.0');
        $this->assertSame([2450, 810, 'Lieferant Hier', 'Audio Hier'], [$product['price_cents'], $product['vat_rate_basis_points'], $product['supplier_name'], $product['category_name']]);
        $this->postJson('/api/v1/me/orders', [
            'budget_id' => $this->getJson('/api/v1/me/budgets')->json('data.0.id'),
            'delivery_unit_id' => $this->getJson('/api/v1/org/units?unit_type=school_house')->json('data.0.id'),
            'class_unit_id' => $this->getJson('/api/v1/org/units?unit_type=class')->json('data.0.id'),
            'pupil_count' => 3,
            'reason' => 'Für den Unterricht',
            'total_cents' => 3 * $product['price_cents'],
            'items' => [['product_id' => $product['id'], 'per_pupil' => 1]],
        ], ['Idempotency-Key' => (string) str()->uuid()])->assertCreated();
        $this->assertSame(1, Order::query()->count());
    }

    public function test_suchen_filtern_und_blaettern(): void
    {
        [$product, $category] = $this->school();
        $parent = ProductCategory::query()->create(['name' => 'Geräte']);
        $category->update(['parent_id' => $parent->id]);
        $attributes = $product->only(['supplier_id', 'vat_code']);
        Product::query()->create([...$attributes, 'category_id' => $parent->id, 'article_number' => 'SW-1', 'name' => 'Zeichenprogramm 100%', 'product_type' => 'software', 'price_cents' => 100]);
        Product::query()->create([...$attributes, 'category_id' => $parent->id, 'article_number' => 'ALT-1', 'name' => 'Alt', 'product_type' => 'hardware', 'price_cents' => 100, 'is_active' => false]);
        $this->actingAs($this->account());

        $names = fn (string $query): array => array_column((array) $this->getJson("/api/v1/org/products?{$query}")->assertOk()->json('data'), 'name');
        $this->assertSame(['Kopfhörer', 'Zeichenprogramm 100%'], $names(''));
        $this->assertSame(['Zeichenprogramm 100%', 'Kopfhörer'], $names('sort=price_cents'));
        $this->assertSame(['Zeichenprogramm 100%'], $names('product_type=software'));
        $this->assertSame(['Kopfhörer'], $names("category_id={$category->id}"));
        $this->assertCount(2, $names("category_id={$parent->id}&supplier_id={$product->supplier_id}"));
        $this->assertSame([], $names('q=1_0'));

        $first = $this->getJson('/api/v1/org/products?limit=1&q=e')->assertJsonPath('meta.has_more', true);
        $this->getJson((string) $first->json('links.next'))->assertOk()->assertJsonPath('data.0.name', 'Zeichenprogramm 100%')->assertJsonPath('meta.has_more', false);
        foreach (['product_type=buch', 'category_id=x', 'q[]=x', 'q=a%00b', 'q=%FF', 'q='.str_repeat('a', 101), 'sort=supplier_id', 'is_active=0', 'cursor=x'] as $query) {
            $this->getJson("/api/v1/org/products?{$query}")->assertUnprocessable()->assertHeader('Content-Type', 'application/problem+json');
        }
        $this->getJson('/api/v1/org/units?unit_type=department')->assertUnprocessable();

        $product->supplier->update(['is_active' => false]);
        $this->assertSame([], $names(''));
    }

    public function test_fehler_der_aufrufenden_seite_stehen_nicht_im_protokoll(): void
    {
        $handler = app(ExceptionHandler::class);
        $this->assertFalse($handler->shouldReport(ProblemException::common(422, 'invalid_sort', 'Eingabe')));
        $this->assertTrue($handler->shouldReport(ProblemException::common(503, 'service_unavailable')));
    }

    public function test_nur_die_eigene_schule_und_nur_noetige_angaben(): void
    {
        $this->school('Dort', $this->otherOrganization());
        $this->actingAs($this->account());
        foreach (array_keys(self::PATHS) as $path) {
            $this->getJson("/api/v1/{$path}")->assertOk()->assertJsonCount(0, 'data');
        }

        [, , $budget] = $this->school();
        $budget->update(['account_code' => '3110.00']);
        Budget::query()->create(['unit_id' => $budget->unit_id, 'name' => 'Abgelaufen', 'valid_from' => '2020-01-01', 'valid_until' => '2020-12-31', 'amount_cents' => 100]);
        OrganizationUnit::query()->create(['unit_type' => 'department', 'name' => 'Musik']);
        $schemas = json_decode((string) file_get_contents(base_path('openapi/shop-v1.json')), true, flags: JSON_THROW_ON_ERROR)['components']['schemas'];
        foreach (['org/products' => ['Product', 1], 'org/product-categories' => ['ProductCategory', 1], 'org/units' => ['Unit', 2], 'me/budgets' => ['OpenBudget', 1]] as $path => [$schema, $count]) {
            $response = $this->getJson("/api/v1/{$path}")->assertOk()->assertJsonCount($count, 'data');
            $this->assertEqualsCanonicalizing(array_keys($schemas[$schema]['properties']), array_keys((array) $response->json('data.0')), $path);
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
            foreach (['Dort', '7654321', '3110.00', 'KD-99', 'bestellung@'] as $private) {
                $this->assertStringNotContainsString($private, (string) $response->getContent(), $path);
            }
        }
    }

    public function test_anmeldung_und_recht(): void
    {
        foreach (array_keys(self::PATHS) as $path) {
            $this->get("/api/v1/{$path}")->assertUnauthorized()->assertHeader('Content-Type', 'application/problem+json');
        }
        $this->actingAs($this->account());
        $denied = '';
        Gate::before(function (User $user, string $asked) use (&$denied): ?bool {
            return $asked === $denied ? false : null;
        });
        foreach (self::PATHS as $path => $ability) {
            $denied = $ability;
            $this->getJson("/api/v1/{$path}")->assertForbidden();
            $denied = '';
            $this->getJson("/api/v1/{$path}")->assertOk();
        }
    }

    /** @return array{Product, ProductCategory, Budget} */
    private function school(string $name = 'Hier', ?Organization $organization = null): array
    {
        $owner = $organization === null ? [] : ['organization_id' => $organization->id];
        $today = now('Europe/Zurich')->toDateString();
        $house = OrganizationUnit::query()->create(['unit_type' => 'school_house', 'name' => "Haus {$name}", ...$owner]);
        OrganizationUnit::query()->create(['unit_type' => 'class', 'name' => "5a {$name}", 'school_year' => '2026/27', ...$owner]);
        $supplier = Supplier::query()->create(['name' => "Lieferant {$name}", 'customer_number' => 'KD-99', 'order_email' => 'bestellung@firma.example', ...$owner]);
        $category = ProductCategory::query()->create(['name' => "Audio {$name}", ...$owner]);

        return [
            Product::query()->create(['supplier_id' => $supplier->id, 'category_id' => $category->id, 'article_number' => 'KH-1', 'name' => 'Kopfhörer', 'product_type' => 'accessory', 'price_cents' => 2450, 'vat_code' => 'standard', ...$owner]),
            $category,
            Budget::query()->create(['unit_id' => $house->id, 'name' => "ICT {$name}", 'valid_from' => $today, 'valid_until' => $today, 'amount_cents' => 7654321, ...$owner]),
        ];
    }
}
