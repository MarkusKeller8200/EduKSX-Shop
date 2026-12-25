<?php

namespace Tests\Feature;

use App\Api\Idempotency;
use App\Enums\Decision;
use App\Enums\DecisionLevel;
use App\Enums\OrderStatus;
use App\Models\Budget;
use App\Models\BudgetApprover;
use App\Models\IdempotencyKey;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Organization;
use App\Models\OrganizationUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\User;
use App\Orders\Ordering;
use App\Support\ExpiredRows;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

/** Eigene Bestellungen über die API (KONZEPT-SHOP Kapitel 7, #32); alle Angaben sind erfunden. */
final class OrderApiTest extends ShopTestCase
{
    private const string URL = '/api/v1/me/orders';

    private const string KEY = '3f0c8a52-6d1e-4b7a-9c44-1f2e3d4c5b6a';

    public function test_eigene_bestellungen_lesen_fremde_gibt_es_nicht(): void
    {
        $me = $this->account();
        $colleague = $this->account();
        $there = $this->otherOrganization();
        $foreign = $this->account(organization: $there);
        $own = $this->order($me, '2026-0001');
        $second = $this->order($me, '2026-0002');
        $others = [$this->order($colleague, '2026-0003'), $this->order($foreign, '2026-0001', $there)];
        $draft = Order::query()->create(['requested_by_id' => $me->id, 'reason' => 'Entwurf']);
        $this->actingAs($me);

        $list = $this->getJson(self::URL)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.has_more', false);
        $this->assertSame([$second->id, $own->id], array_column((array) $list->json('data'), 'id'));
        $this->assertStringContainsString('no-store', (string) $list->headers->get('Cache-Control'));
        $this->assertArrayNotHasKey('reason', (array) $list->json('data.0'));

        // eine Seite nach der anderen, ohne Lücke
        $first = $this->getJson(self::URL.'?limit=1')->assertJsonPath('data.0.id', $second->id)->assertJsonPath('meta.has_more', true);
        $this->getJson((string) $first->json('links.next'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $own->id);

        $detail = $this->getJson(self::URL."/{$own->id}")->assertOk()->assertHeader('ETag', "\"{$own->id}.1\"")
            ->assertJsonPath('data.number', '2026-0001')->assertJsonPath('data.total_cents', 4900)->assertJsonPath('data.status_label', 'Wartet auf Freigabe')
            ->assertJsonPath('data.items.0.name', 'Kopfhörer')->assertJsonPath('data.items.0.received_quantity', 0);
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/', (string) $detail->json('data.submitted_at'));
        $this->assertArrayNotHasKey('requested_by_id', (array) $detail->json('data'));

        foreach ([...$others, $draft] as $order) {
            $this->assertProblem($this->getJson(self::URL."/{$order->id}"), 404, 'not_found')->assertJsonPath('detail', 'Diese Bestellung gibt es nicht.');
        }
        $filters = substr(hash('sha256', '[]'), 0, 16);
        foreach ([[], ['submitted_at' => 'gestern', 'id' => $own->id], ['submitted_at' => '2027-01-01', 'id' => 'x']] as $values) {
            $cursor = rtrim(strtr(base64_encode((string) json_encode(['c' => $values, 'f' => $filters])), '+/', '-_'), '=');
            DB::beginTransaction();
            $this->assertProblem($this->getJson(self::URL."?cursor={$cursor}"), 422, 'invalid_cursor');
            DB::rollBack();
        }
    }

    /** Antworten und Texte der Aufzählungen stimmen mit openapi/shop-v1.json überein (API-Standard A8, D3). */
    public function test_antworten_entsprechen_der_beschreibung(): void
    {
        $schemas = json_decode((string) file_get_contents(base_path('openapi/shop-v1.json')), true, flags: JSON_THROW_ON_ERROR)['components']['schemas'];
        $order = $this->order($me = $this->account(), '2026-0001');
        $order->decisions()->create(['level' => 'first', 'decision' => 'returned', 'amount_cents' => 4900]);
        $this->actingAs($me);
        $list = $this->getJson(self::URL);
        $detail = $this->getJson(self::URL."/{$order->id}")->json('data');
        foreach (['OrderPage' => $list->json(), 'OrderSummary' => $list->json('data.0'), 'CursorMeta' => $list->json('meta'), 'CursorLinks' => $list->json('links'), 'Order' => $detail, 'OrderItem' => $detail['items'][0], 'OrderDecision' => $detail['decisions'][0]] as $name => $value) {
            $this->assertEqualsCanonicalizing(array_keys($schemas[$name]['properties']), array_keys($value), $name);
        }
        $labels = fn (array $cases): array => array_column(array_map(fn (OrderStatus|Decision|DecisionLevel $case): array => [$case->value, $case->label()], $cases), 1, 0);
        $this->assertSame(array_diff_key($labels(OrderStatus::cases()), ['draft' => '']), $schemas['Order']['properties']['status']['x-eduksx-labels']);
        $this->assertSame($labels(Decision::cases()), $schemas['OrderDecision']['properties']['decision']['x-eduksx-labels']);
        $this->assertSame($labels(DecisionLevel::cases()), $schemas['OrderDecision']['properties']['level']['x-eduksx-labels']);
    }

    public function test_entscheid_steht_ohne_namen_in_der_antwort(): void
    {
        $order = $this->order($me = $this->account(), '2026-0001');
        $approver = $this->account();
        $this->actingAs($approver);
        $order->decisions()->create(['level' => 'first', 'decision' => 'returned', 'decided_by_id' => $approver->id, 'reason' => 'Bitte kürzer', 'amount_cents' => 4900]);
        $response = $this->actingAs($me)->getJson(self::URL."/{$order->id}")->assertJsonPath('data.decisions.0.reason', 'Bitte kürzer')->assertJsonPath('data.decisions.0.decided_on', now('Europe/Zurich')->toDateString());
        $this->assertStringNotContainsString($approver->id, (string) $response->getContent());
        $this->assertStringNotContainsString($approver->name, (string) $response->getContent());
    }

    public function test_bestellung_erfassen_laesst_den_warenkorb_stehen(): void
    {
        $body = $this->body();
        $this->actingAs($me = $this->account());
        $cart = Ordering::openCart($me);

        $response = $this->place($body)->assertCreated()->assertJsonPath('data.status', 'submitted')->assertJsonPath('data.total_cents', 4900);
        $order = Order::query()->whereKeyNot($cart->id)->sole();
        $response->assertHeader('Location', self::URL."/{$order->id}")->assertJsonPath('data.id', $order->id)->assertHeaderMissing('Idempotent-Replayed');
        $this->assertSame([$me->id, now('Europe/Zurich')->year.'-0001', 1, OrderStatus::Submitted], [$order->requested_by_id, $order->number, $order->round, $order->status]);
        $this->assertNotNull($order->awaiting_since);
        $this->assertSame(OrderStatus::Draft, $cart->refresh()->status);
        $this->assertSame(['api'], DB::table('data_changes')->where('subject_id', $order->id)->distinct()->pluck('source')->all());
        $this->assertStringNotContainsString('Unterricht', (string) DB::table('data_changes')->pluck('changes')->implode(''));
    }

    public function test_klasse_und_freier_wunsch(): void
    {
        $body = $this->body();
        $class = OrganizationUnit::query()->create(['unit_type' => 'class', 'name' => '5a', 'school_year' => '2026/27']);
        $this->actingAs($this->account());
        $product = $body['items'][0]['product_id'];
        $response = $this->place([...$body, 'class_unit_id' => $class->id, 'pupil_count' => 20, 'total_cents' => 22 * 2450 + 500, 'items' => [
            ['product_id' => strtoupper($product), 'per_pupil' => 1, 'spare_quantity' => 2],
            ['name' => 'Lupe', 'unit_price_cents' => 500, 'quantity' => 1],
        ]])->assertCreated();
        // ein freier Wunsch geht zuerst zum Einkauf
        $response->assertJsonPath('data.status', 'completing')->assertJsonPath('data.items.0.quantity', 22)->assertJsonPath('data.items.1.is_free_request', true);
        $this->assertNull(Order::query()->sole()->awaiting_since);
    }

    public function test_derselbe_schluessel_ergibt_eine_bestellung(): void
    {
        $body = $this->body();
        $me = $this->account();
        $this->actingAs($me);
        $first = $this->place($body)->assertCreated();
        // andere Reihenfolge der Felder, gross geschriebener Schlüssel: dieselbe Anfrage
        $again = $this->place(array_reverse($body, true), strtoupper(self::KEY))->assertCreated()->assertHeader('Idempotent-Replayed', 'true');
        $this->assertEquals($first->json(), $again->json());
        $this->assertSame($first->headers->get('Location'), $again->headers->get('Location'));
        $this->assertProblem($this->place([...$body, 'reason' => 'Etwas anderes']), 422, 'idempotency_key_reused');
        $this->assertSame([1, 1], [Order::query()->count(), OrderItem::query()->count()]);

        // der Schlüssel gilt nur für die eigene Person
        $this->actingAs($this->account());
        $this->place($body)->assertCreated()->assertHeaderMissing('Idempotent-Replayed');
        $this->assertSame(2, Order::query()->count());

        // nach 24 Stunden ist er wieder frei
        $this->flushSession();
        $this->actingAs($me);
        $this->travel(Idempotency::HOURS)->hours();
        Budget::query()->update(['valid_until' => now('Europe/Zurich')->toDateString()]);
        $this->place($body)->assertCreated()->assertHeaderMissing('Idempotent-Replayed');
        $this->assertSame([3, 2], [Order::query()->count(), IdempotencyKey::query()->count()]);
        $this->assertSame(1, ExpiredRows::delete());
    }

    public function test_schluessel_fehlt_oder_ist_noch_in_arbeit(): void
    {
        $body = $this->body();
        $this->actingAs($me = $this->account());
        foreach ([null, '', 'kein-schluessel'] as $key) {
            $this->assertProblem($this->place($body, $key), 400, 'idempotency_key_required');
        }

        // die erste Anfrage läuft in einer anderen Verbindung noch
        config(['database.connections.zweite' => config('database.connections.pgsql')]);
        $name = Idempotency::lockName($me, 'POST /api/v1/me/orders', self::KEY);
        DB::connection('zweite')->select('select pg_advisory_lock(hashtextextended(?, 0))', [$name]);
        $this->assertProblem($this->place($body), 409, 'idempotency_key_in_use');
        DB::purge('zweite');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_eine_abgelehnte_anfrage_gibt_den_schluessel_wieder_frei(): void
    {
        $body = $this->body();
        $this->actingAs($this->account());
        $this->assertProblem($this->place([...$body, 'total_cents' => 1]), 422, 'validation_failed')->assertJsonStructure(['errors' => ['items']]);
        $this->assertSame([0, 0], [Order::query()->count(), IdempotencyKey::query()->count()]);
        $this->place($body)->assertCreated()->assertJsonPath('data.number', now('Europe/Zurich')->year.'-0001');
    }

    public function test_ungueltige_angaben(): void
    {
        $body = $this->body();
        $there = $this->otherOrganization();
        [$budget, $house, $product] = $this->catalog('Dort', $there);
        $class = OrganizationUnit::query()->create(['unit_type' => 'class', 'name' => '5a', 'school_year' => '2026/27']);
        $this->actingAs($this->account());
        $item = $body['items'][0];
        $cases = [
            'budget_id' => ['budget_id' => $budget->id],
            'delivery_unit_id' => ['delivery_unit_id' => $house->id],
            'class_unit_id' => ['class_unit_id' => $body['delivery_unit_id'], 'pupil_count' => 3],
            'pupil_count' => ['class_unit_id' => $class->id],
            'reason' => ['reason' => ['Liste']],
            'total_cents' => ['total_cents' => '4900'],
            'items' => ['items' => []],
            'items.0' => ['items' => ['Text']],
            'items.0.product_id' => ['items' => [['product_id' => $product->id, 'quantity' => 1]]],
            'items.1.product_id' => ['items' => [$item, ['quantity' => 1]]],
            'items.0.unit_price_cents' => ['items' => [[...$item, 'unit_price_cents' => 1]]],
            'items.0.quantity' => ['items' => [[...$item, 'per_pupil' => 1]]],
            'items.0.per_pupil' => ['items' => [['product_id' => $item['product_id'], 'per_pupil' => 1]]],
            'items.0.spare_quantity' => ['items' => [[...$item, 'spare_quantity' => 1]]],
            // geschützte und unbekannte Felder
            'status' => ['status' => 'approved'],
            'organization_id' => ['organization_id' => $there->id],
            'items.0.order_id' => ['items' => [[...$item, 'order_id' => self::KEY]]],
        ];
        foreach ($cases as $field => $change) {
            $this->travel(1)->minutes();
            $response = $this->assertProblem($this->place([...$body, ...$change]), 422, 'validation_failed');
            $this->assertArrayHasKey($field, (array) $response->json('errors'), $field);
        }
        $this->assertProblem($this->getJson(self::URL.'?status=approved'), 422, 'validation_failed');
        $this->assertProblem($this->getJson(self::URL.'?limit=0'), 422, 'invalid_limit');
        $this->assertSame(0, Order::query()->withoutGlobalScopes()->count());
    }

    public function test_nur_json_von_der_eigenen_seite(): void
    {
        $body = $this->body();
        $this->actingAs($this->account());
        $headers = ['Idempotency-Key' => self::KEY];
        $this->assertProblem($this->post(self::URL, $body, $headers), 415, 'unsupported_media_type');
        $this->assertProblem($this->postJson(self::URL, $body, [...$headers, 'Origin' => 'https://fremd.example']), 403, 'forbidden');
        $server = $this->transformHeadersToServerVars([...$headers, 'Content-Type' => 'application/json']);
        foreach (['{kaputt', '"Text"', '{"reason": "a\u0000b"}'] as $content) {
            $this->assertProblem($this->call('POST', self::URL, server: $server, content: $content), 400, 'bad_request');
        }
        $this->assertProblem($this->postJson(self::URL, ['reason' => str_repeat('a', 1_000_001)], $headers), 413, 'payload_too_large');
        $this->assertSame(0, Order::query()->count());
        $this->postJson(self::URL, $body, [...$headers, 'Origin' => 'http://localhost'])->assertCreated();
    }

    public function test_anmeldung_recht_und_grenze(): void
    {
        $body = $this->body();
        $this->assertProblem($this->get(self::URL), 401, 'unauthenticated');
        $this->assertProblem($this->place($body), 401, 'unauthenticated');

        $me = $this->signedIn();
        for ($i = 0; $i < 10; $i++) {
            $this->place($body, (string) str()->uuid())->assertCreated();
        }
        $this->assertNotNull($this->assertProblem($this->place($body, (string) str()->uuid()), 429, 'too_many_requests')->headers->get('Retry-After'));

        // eine abgelaufene Sitzung antwortet im selben Format, nicht mit der Anmeldeseite
        $this->travel(9)->hours();
        $this->assertProblem($this->get(self::URL), 401, 'unauthenticated');

        // geprüft wird das Recht, nicht die Rolle
        $this->actingAs($me);
        foreach (['own_orders.read' => 'getJson', 'own_orders.write' => 'postJson'] as $ability => $method) {
            Gate::before(fn (User $user, string $asked): ?bool => $asked === $ability ? false : null);
            $this->assertProblem($this->{$method}(self::URL), 403, 'forbidden');
        }
    }

    public function test_entfernter_text_steht_auch_nicht_in_der_gespeicherten_antwort(): void
    {
        $body = $this->body();
        $me = $this->account();
        $this->actingAs($me);
        $number = (string) $this->place($body)->json('data.number');
        $today = now('Europe/Zurich')->toDateString();
        $approver = $this->account();
        BudgetApprover::query()->create(['budget_id' => $body['budget_id'], 'user_id' => $approver->id, 'level' => 'first', 'valid_from' => $today, 'valid_until' => $today]);
        $this->actingAs($approver);
        Ordering::eraseText($approver, $number, 'reason');
        $this->assertNull(IdempotencyKey::query()->sole()->response);
        $this->actingAs($me);
        $this->place($body)->assertCreated()->assertHeader('Idempotent-Replayed', 'true')->assertJsonPath('data.reason', null)->assertJsonPath('data.number', $number);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return TestResponse<Response>
     */
    private function place(array $body, ?string $key = self::KEY): TestResponse
    {
        return $this->postJson(self::URL, $body, $key === null ? [] : ['Idempotency-Key' => $key]);
    }

    /**
     * @param  TestResponse<Response>  $response
     * @return TestResponse<Response>
     */
    private function assertProblem(TestResponse $response, int $status, string $code): TestResponse
    {
        $response->assertStatus($status)->assertHeader('Content-Type', 'application/problem+json')->assertJsonPath('code', $code);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        return $response;
    }

    /** @return array{budget_id: string, delivery_unit_id: string, reason: string, total_cents: int, items: list<array{product_id: string, quantity: int}>} */
    private function body(): array
    {
        [$budget, $house, $product] = $this->catalog('Hier');

        return ['budget_id' => $budget->id, 'delivery_unit_id' => $house->id, 'reason' => 'Für den Unterricht', 'total_cents' => 4900, 'items' => [['product_id' => $product->id, 'quantity' => 2]]];
    }

    /** @return array{Budget, OrganizationUnit, Product} */
    private function catalog(string $name, ?Organization $organization = null): array
    {
        $owner = $organization === null ? [] : ['organization_id' => $organization->id];
        $today = now('Europe/Zurich')->toDateString();
        $house = OrganizationUnit::query()->create(['unit_type' => 'school_house', 'name' => "Haus {$name}", ...$owner]);
        $supplier = Supplier::query()->create(['name' => "Lieferant {$name}", ...$owner]);
        $category = ProductCategory::query()->create(['name' => "Kategorie {$name}", ...$owner]);

        return [
            Budget::query()->create(['unit_id' => $house->id, 'name' => "Budget {$name}", 'valid_from' => $today, 'valid_until' => $today, 'amount_cents' => 1000000, ...$owner]),
            $house,
            Product::query()->create(['supplier_id' => $supplier->id, 'category_id' => $category->id, 'article_number' => 'KH-1', 'name' => 'Kopfhörer', 'product_type' => 'accessory', 'price_cents' => 2450, 'vat_code' => 'standard', ...$owner]),
        ];
    }

    private function order(User $user, string $number, ?Organization $organization = null): Order
    {
        $owner = $organization === null ? [] : ['organization_id' => $organization->id];
        [$budget, $house, $product] = $this->catalog($number, $organization);
        $order = Order::query()->create(['requested_by_id' => $user->id, 'number' => $number, 'budget_id' => $budget->id, 'delivery_unit_id' => $house->id, 'reason' => 'Für den Unterricht', 'status' => 'submitted', 'submitted_at' => now(), ...$owner]);
        $order->items()->create(['product_id' => $product->id, 'name' => 'Kopfhörer', 'quantity' => 2, 'unit_price_cents' => 2450, 'vat_rate_basis_points' => 810, ...$owner]);

        return $order;
    }
}
