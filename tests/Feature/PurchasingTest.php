<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Budget;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Organization;
use App\Models\OrganizationUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\User;
use App\Orders\BudgetState;
use App\Orders\Purchasing;
use App\Support\LocalDate;
use App\Support\PdfDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Page;
use Symfony\Component\HttpFoundation\Response;

/** Sammelbestellung, Lieferung, Rechnungsbetrag und Bestellbeleg (KONZEPT-SHOP Kapitel 2 bis 6, #26); alle Angaben sind erfunden. */
final class PurchasingTest extends ShopTestCase
{
    private Supplier $supplier;

    private User $buyer;

    private Budget $budget;

    protected function setUp(): void
    {
        parent::setUp();
        $this->supplier = Supplier::query()->create(['name' => 'Muster Informatik AG', 'customer_number' => 'K-77']);
        $this->budget = $this->budget();
        $this->buyer = $this->account(Role::Editor);
        $this->actingAs($this->buyer);
    }

    public function test_positionen_mehrerer_bestellungen_in_einer_sammelbestellung(): void
    {
        $anna = User::factory()->role(Role::Reader)->create(['organization_id' => $this->budget->organization_id, 'name' => 'Anna Beispiel']);
        $one = $this->order([[2, 10_000]], $anna);
        $two = $this->order([[3, 10_000], [1, 5_000, 'Lupe']]);
        $one->update(['reason' => 'Geheimer Grund']);
        $this->get('/einkauf/bestellungen')->assertInertia(fn (Page $page) => $page->component('einkauf/bestellungen')->has('open', 3)->where('counts.purchasing', 3)->where('suppliers.0.label', 'Muster Informatik AG (2 offen)'));
        $this->get("/einkauf/bestellungen/neu?lieferant={$this->supplier->id}")->assertInertia(fn (Page $page) => $page->component('einkauf/neu')->has('items', 3)->has('orders', 2))
            ->assertDontSee('Geheimer Grund')->assertDontSee('Anna Beispiel');

        $this->purchase([$one, $two])->assertSessionHasNoErrors();
        $purchase = PurchaseOrder::query()->sole();
        $this->assertSame('EK-'.substr(LocalDate::today(), 0, 4).'-0001', $purchase->number);
        $this->assertSame([OrderStatus::Ordered, OrderStatus::Ordered], [$one->refresh()->status, $two->refresh()->status]);
        // Kennungen in Grossbuchstaben und unbekannte führen nie zu einem Fehler 500
        $this->post('/einkauf/bestellungen/freigabe', ['order_id' => (string) str()->uuid7(), 'prices' => [$one->id => '1']])->assertNotFound();
        $this->store([strtoupper($one->items->firstOrFail()->id) => '1'])->assertSessionHasErrors('items');
        // was bestellt ist, bestellt niemand nochmals
        $this->purchase([$one])->assertSessionHasErrors('items');
        $this->get("/einkauf/bestellungen/{$purchase->id}")->assertInertia(fn (Page $page) => $page->component('einkauf/bestellung')->has('items', 3)->where('items.0.requester', 'Anna Beispiel')->where('purchase.total_cents', 55_000))
            ->assertDontSee('Geheimer Grund');

        $pdf = (string) $this->get("/einkauf/bestellungen/{$purchase->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
        foreach ([$purchase->number, 'K-77', 'Lupe', 'Haus Dorf', '(5)', '(500.00)', '550.00'] as $text) {
            $this->assertStringContainsString($text, $pdf);
        }
        foreach (['Anna', 'Beispiel', 'Geheimer', $this->buyer->name, 'ICT-Ger', "({$one->number})"] as $text) {
            $this->assertStringNotContainsString($text, $pdf);
        }
    }

    public function test_teillieferung_und_storno_des_rests(): void
    {
        $order = $this->order([[5, 1_000]], $me = $this->account());
        $this->purchase([$order]);
        $line = PurchaseOrderItem::query()->sole();
        $purchase = $line->purchase_order_id;
        $this->actingAs($me);
        $url = "/bestellungen/{$order->id}/lieferung";
        $this->post($url, $this->delivery([$line->id => 6]))->assertSessionHasErrors('quantities');
        $this->post($url, $this->delivery([$line->id => 0]))->assertSessionHasErrors('quantities');
        $this->post($url, ['received_on' => now()->addDays(2)->toDateString()] + $this->delivery([$line->id => 1]))->assertSessionHasErrors('received_on');
        $this->post($url, ['received_on' => '2026-01-01'] + $this->delivery([$line->id => 1]))->assertSessionHasErrors('received_on');
        $this->post($url, $this->delivery([strtoupper($line->id) => 2]))->assertRedirect("/bestellungen/{$order->id}")->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::PartiallyReceived, $order->refresh()->status);
        $this->get("/bestellungen/{$order->id}")->assertInertia(fn (Page $page) => $page->where('items.0.received_quantity', 2)->where('items.0.purchase_id', $line->id));

        $this->actingAs($this->buyer);
        $cancel = "/einkauf/bestellungen/positionen/{$line->order_item_id}/stornieren";
        $this->post($cancel)->assertSessionHasErrors('reason');
        $this->post($cancel, ['reason' => 'Nicht mehr lieferbar'])->assertSessionHasNoErrors();
        $order->refresh();
        $this->assertSame([OrderStatus::Received, 'Nicht mehr lieferbar', 2_000], [$order->status, $order->cancel_reason, $order->totalCents()]);
        $this->assertSame(2_000, BudgetState::of($this->budget)->props()['reserved_cents']);
        $this->assertLogged('order.cancelled', ['order_id' => $order->id, 'quantity' => 3]);
        $this->post($cancel, ['reason' => 'Nochmals'])->assertSessionHasErrors('reason');

        // eine irrtümliche Lieferung lässt sich zurücknehmen, solange der Rechnungsbetrag fehlt
        $receipt = $line->receipts()->sole();
        $this->delete("/einkauf/bestellungen/lieferungen/{$receipt->id}")->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Ordered, $order->refresh()->status);
        $this->post("/einkauf/bestellungen/{$purchase}/lieferung", $this->delivery([$line->id => 2]));
        $this->actingAs($this->account(Role::Editor));
        $this->invoice($purchase, 2_100)->assertSessionHasNoErrors();
        $this->delete('/einkauf/bestellungen/lieferungen/'.$line->receipts()->sole()->id)->assertSessionHasErrors('receipt');
        $this->assertSame(OrderStatus::Closed, $order->refresh()->status);
    }

    public function test_vor_der_lieferung_storniert_ist_ganz_storniert(): void
    {
        $order = $this->order([[1, 1_000], [1, 2_000, 'Lupe']]);
        [$first, $second] = $order->items->all();
        $this->post("/einkauf/bestellungen/positionen/{$first->id}/stornieren", ['reason' => 'Doppelt'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Approved, $order->refresh()->status);
        $this->purchase([$order])->assertSessionHasNoErrors();
        $this->post('/einkauf/bestellungen/positionen/'.strtoupper($second->id).'/stornieren', ['reason' => 'Doppelt'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
        $this->assertSame(0, BudgetState::of($this->budget)->props()['reserved_cents']);
        $this->get('/einkauf/bestellungen')->assertInertia(fn (Page $page) => $page->has('open', 0)->where('purchases.0.state.value', 'cancelled'));
        // vor der Freigabe und nach dem Ende storniert der Einkauf nichts
        foreach (['submitted', 'returned', 'cancelled', 'draft'] as $status) {
            $other = $this->order([[1, 1_000]]);
            $other->update(['status' => $status]);
            $this->post("/einkauf/bestellungen/positionen/{$other->items->firstOrFail()->id}/stornieren", ['reason' => 'x'])->assertNotFound();
            $this->purchase([$other])->assertSessionHasErrors('items');
        }
    }

    public function test_hoeherer_preis_verlangt_eine_neue_freigabe(): void
    {
        // mehr als 10 Prozent und mehr als 50 Franken: beide Werte müssen überschritten sein
        foreach ([[10_000, 15_000, true], [100_000, 110_000, true], [100_000, 110_001, false], [10_000, 15_001, false]] as [$approved, $price, $isAllowed]) {
            $order = $this->order([[1, $approved]]);
            $response = $this->purchase([$order], $price);
            $isAllowed ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('items');
            $this->assertSame($isAllowed ? OrderStatus::Ordered : OrderStatus::Approved, $order->refresh()->status);
        }
        $item = $order->items->firstOrFail();
        $url = '/einkauf/bestellungen/freigabe';
        $this->post($url, ['order_id' => $order->id, 'prices' => [$item->id => '100']])->assertSessionHasErrors('items');
        $this->post($url, ['order_id' => $order->id, 'prices' => [$item->id => '150.01']])->assertRedirect('/einkauf/bestellungen')->assertSessionHasNoErrors();
        $order->refresh();
        $this->assertSame([OrderStatus::Submitted, 2, 15_001], [$order->status, $order->round, $order->totalCents()]);
        $this->assertNotNull($order->awaiting_since);
        $this->assertLogged('order.repriced', ['order_id' => $order->id, 'old_cents' => 10_000, 'new_cents' => 15_001]);
        $this->purchase([$order])->assertSessionHasErrors('items');

        // ist ein Teil schon bestellt, bleibt nur der Storno
        $partial = $this->order([[1, 10_000], [1, 10_000, 'Lupe']]);
        [$first, $second] = $partial->items->all();
        $this->store([$first->id => '100'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Approved, $partial->refresh()->status);
        $this->store([$second->id => '400'])->assertSessionHasErrors('items');
        $this->post($url, ['order_id' => $partial->id, 'prices' => [$second->id => '400']])->assertSessionHasErrors('items');
    }

    public function test_rechnungsbetrag_schliesst_ab_und_belastet_das_budget(): void
    {
        $other = $this->budget('Mathematik');
        [$one, $two] = [$this->order([[1, 10_000]]), $this->order([[1, 20_000]], budget: $other)];
        $this->purchase([$one, $two], 10_000);
        $purchase = PurchaseOrder::query()->sole();
        $this->assertSame([10_000, 0], $this->reservedAndSpent($this->budget));
        $clerk = $this->account(Role::Editor);
        $this->actingAs($clerk);
        $this->invoice($purchase->id, 10_500)->assertSessionHasErrors('amount');
        $this->receiveAll($purchase);
        $this->invoice($purchase->id, 10_500)->assertSessionHasNoErrors();
        $this->assertSame([OrderStatus::Closed, OrderStatus::Received], [$one->refresh()->status, $two->refresh()->status]);
        $this->assertNotNull($one->closed_at);
        $this->assertSame([0, 10_500], $this->reservedAndSpent($this->budget));
        $this->assertSame([10_000, 0], $this->reservedAndSpent($other));
        $this->assertLogged('order.invoiced', ['budget_id' => $this->budget->id, 'amount_cents' => 10_500]);
        // wer ist nach dem Rechnungsbetrag nicht mehr nötig
        $this->get("/einkauf/bestellungen/{$purchase->id}")->assertInertia(fn (Page $page) => $page->where('items.0.requester', null)->whereNot('items.1.requester', null)->where('receipts.0.received_by', null)->where('receipts.1.received_by', $clerk->name));

        // berichtigen braucht die gesehene Fassung und geht nur, bis der Beleg abgelegt ist
        $this->invoice($purchase->id, 11_000, version: 99)->assertSessionHasErrors('lock_version');
        $this->invoice($purchase->id, 11_000, version: 1)->assertSessionHasNoErrors();
        $this->assertSame([0, 11_000], $this->reservedAndSpent($this->budget));
        $one->refresh()->update(['voucher_filed_at' => now()]);
        $this->invoice($purchase->id, 12_000, version: 2)->assertSessionHasErrors('amount');
        $this->invoice($purchase->id, 1, budget: $this->budget('Fremd')->id)->assertNotFound();
    }

    public function test_funktionstrennung(): void
    {
        // wer bestellt und empfangen hat, erfasst den Betrag nicht
        $order = $this->order([[1, 10_000]]);
        $this->purchase([$order]);
        $purchase = PurchaseOrder::query()->sole();
        $this->receiveAll($purchase);
        $this->invoice($purchase->id, 10_000)->assertSessionHasErrors('amount');

        // wer eingereicht oder freigegeben hat, auch nicht
        [$requester, $approver] = [$this->account(Role::Editor), $this->account(Role::Editor)];
        $order->refresh()->update(['requested_by_id' => $requester->id]);
        $order->decisions()->create(['level' => 'first', 'decision' => 'approved', 'decided_by_id' => $approver->id, 'amount_cents' => 10_000]);
        foreach ([$requester, $approver] as $user) {
            $this->actingAs($user);
            $this->invoice($purchase->id, 10_000)->assertSessionHasErrors('amount');
        }
        $this->assertSame(OrderStatus::Received, $order->refresh()->status);

        // hat eine andere Person empfangen, darf wer bestellt hat den Betrag erfassen, danach aber nichts mehr empfangen
        $second = $this->budget('Mathematik');
        [$a, $b] = [$this->order([[1, 10_000]], $mine = $this->account()), $this->order([[1, 10_000]], budget: $second)];
        $this->actingAs($this->buyer);
        $this->purchase([$a, $b]);
        $purchase = PurchaseOrder::query()->whereKeyNot($purchase->id)->sole();
        [$lineA, $lineB] = $purchase->items->all();
        $this->actingAs($mine);
        $this->post("/bestellungen/{$a->id}/lieferung", $this->delivery([$lineA->id => 1]))->assertSessionHasNoErrors();
        $this->actingAs($this->buyer);
        $this->invoice($purchase->id, 10_000)->assertSessionHasNoErrors();
        $this->post("/einkauf/bestellungen/{$purchase->id}/lieferung", $this->delivery([$lineB->id => 1]))->assertSessionHasErrors('quantities');
    }

    public function test_bestellbeleg_ab_abschluss_mit_protokoll(): void
    {
        $approver = User::factory()->role(Role::Reader)->create(['organization_id' => $this->budget->organization_id, 'name' => 'Beat Freigabe']);
        $order = $this->order([[2, 10_000]]);
        $order->update(['reason' => 'Geheimer Grund']);
        $order->decisions()->create(['level' => 'first', 'decision' => 'approved', 'decided_by_id' => $approver->id, 'reason' => 'Geheimer Entscheid', 'amount_cents' => 20_000]);
        $this->purchase([$order]);
        $purchase = PurchaseOrder::query()->sole();
        $this->receiveAll($purchase);
        $this->get('/budgets/belege')->assertForbidden();
        $this->post('/abmelden');

        $this->signedIn(Role::Finance);
        $url = "/budgets/belege/{$order->id}";
        $this->get("{$url}/pdf")->assertNotFound();
        $this->post("{$url}/abgelegt")->assertNotFound();
        $this->get('/einkauf/bestellungen')->assertForbidden();
        $purchase->invoices()->create(['budget_id' => $this->budget->id, 'invoice_number' => 'R-99', 'invoiced_on' => LocalDate::today(), 'amount_cents' => 20_500]);
        $order->refresh()->update(['status' => 'closed', 'closed_at' => now()]);
        $this->get('/budgets/belege')->assertInertia(fn (Page $page) => $page->component('budgets/belege')->has('orders', 1)->where('orders.0.filed_on', null))->assertDontSee('Beat Freigabe');
        $this->assertSame(0, DB::table('security_events')->where('action', 'order.voucher_exported')->count());
        $pdf = (string) $this->get("{$url}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
        $this->get("{$url}/pdf")->assertOk();
        $this->assertSame(2, DB::table('security_events')->where('action', 'order.voucher_exported')->count());
        foreach ([$order->number, 'Beat Freigabe', '200.00', 'R-99', '205.00', $purchase->number] as $text) {
            $this->assertStringContainsString((string) $text, $pdf);
        }
        $this->assertStringNotContainsString('Geheim', $pdf);
        $this->post("{$url}/abgelegt")->assertSessionHasNoErrors();
        $this->assertNotNull($order->refresh()->voucher_filed_at);
        $this->post("{$url}/abgelegt")->assertNotFound();
        $this->travel(11)->minutes();
        $this->get("{$url}/pdf")->assertRedirect('/bestaetigen');
    }

    public function test_wer_was_darf(): void
    {
        $order = $this->order([[1, 10_000]]);
        $item = $order->items->firstOrFail();
        $this->purchase([$order]);
        $line = PurchaseOrderItem::query()->sole();
        $purchase = $line->purchase_order_id;
        foreach ([Role::Reader, Role::Finance] as $role) {
            $this->actingAs($this->account($role));
            foreach (['', "/neu?lieferant={$this->supplier->id}", "/{$purchase}", "/{$purchase}/pdf"] as $path) {
                $this->get("/einkauf/bestellungen{$path}")->assertForbidden();
            }
            $this->store([$item->id => '1'])->assertForbidden();
            $this->post('/einkauf/bestellungen/freigabe')->assertForbidden();
            $this->put("/einkauf/bestellungen/{$purchase}")->assertForbidden();
            $this->post("/einkauf/bestellungen/{$purchase}/lieferung")->assertForbidden();
            $this->invoice($purchase, 1)->assertForbidden();
            $this->post("/einkauf/bestellungen/positionen/{$item->id}/stornieren")->assertForbidden();
            $this->delete("/einkauf/bestellungen/lieferungen/{$line->id}")->assertForbidden();
            // die Lieferung einer fremden Bestellung bestätigt niemand
            $this->post("/bestellungen/{$order->id}/lieferung", $this->delivery([$line->id => 1]))->assertNotFound();
        }
        $this->assertSame(OrderStatus::Ordered, $order->refresh()->status);
    }

    public function test_schulen_bleiben_getrennt(): void
    {
        $there = $this->otherOrganization();
        $supplier = Supplier::query()->create(['organization_id' => $there->id, 'name' => 'Fremd AG']);
        $foreign = $this->order([[1, 10_000]], $this->account(organization: $there), $this->budget('Fremd', $there));
        $purchase = PurchaseOrder::query()->create(['organization_id' => $there->id, 'supplier_id' => $supplier->id, 'number' => 'EK-2026-0009', 'ordered_on' => LocalDate::today()]);
        $item = OrderItem::query()->withoutGlobalScopes()->where('order_id', $foreign->id)->firstOrFail();
        $this->get('/einkauf/bestellungen')->assertInertia(fn (Page $page) => $page->has('open', 0)->has('purchases', 0));
        $this->get("/einkauf/bestellungen/{$purchase->id}")->assertNotFound();
        $this->get("/einkauf/bestellungen/{$purchase->id}/pdf")->assertNotFound();
        $this->get("/einkauf/bestellungen/neu?lieferant={$supplier->id}")->assertNotFound();
        $this->store([$item->id => '1'])->assertSessionHasErrors('items');
        $this->post("/einkauf/bestellungen/positionen/{$item->id}/stornieren", ['reason' => 'x'])->assertNotFound();
        $this->assertSame('approved', DB::table('orders')->where('id', $foreign->id)->value('status'));
    }

    public function test_fehlerhafte_angaben(): void
    {
        $order = $this->order([[1, 10_000]]);
        $item = $order->items->firstOrFail();
        $this->post('/einkauf/bestellungen', ['supplier_id' => $this->supplier->id, 'ordered_on' => LocalDate::today()])->assertSessionHasErrors('prices');
        $this->store([$item->id => 'viel'])->assertSessionHasErrors("prices.{$item->id}");
        $this->store([$item->id => ['1']])->assertSessionHasErrors("prices.{$item->id}");
        $this->store(['unsinn' => '1'])->assertNotFound();
        $this->get('/einkauf/bestellungen/neu')->assertNotFound();
        // ein Artikel eines anderen Lieferanten gehört nicht in diese Bestellung
        $category = ProductCategory::query()->create(['name' => 'Zubehör', 'position' => 1]);
        $product = Product::query()->create(['supplier_id' => Supplier::query()->create(['name' => 'Beispiel GmbH'])->id, 'category_id' => $category->id, 'article_number' => 'X', 'name' => 'Maus', 'product_type' => 'accessory', 'price_cents' => 100, 'vat_code' => 'standard']);
        $item->update(['product_id' => $product->id]);
        $this->store([$item->id => '100'])->assertSessionHasErrors('items');
    }

    public function test_hinweis_zum_vergaberecht_und_nummer_des_lieferanten(): void
    {
        $this->purchase([$this->order([[1, 9_999_999]])]);
        $purchase = PurchaseOrder::query()->sole();
        $url = "/einkauf/bestellungen/{$purchase->id}";
        $this->get($url)->assertInertia(fn (Page $page) => $page->where('isTenderHint', false));
        $this->purchase([$this->order([[1, 1]])]);
        $this->assertSame(10_000_000, Purchasing::yearTotal($this->supplier, substr(LocalDate::today(), 0, 4)));
        $this->get($url)->assertInertia(fn (Page $page) => $page->where('isTenderHint', true));
        $this->put($url, ['supplier_reference' => 'AB-1', 'lock_version' => 1])->assertSessionHasNoErrors();
        $this->put($url, ['supplier_reference' => 'AB-2', 'lock_version' => 1])->assertSessionHasErrors('lock_version');
        $this->assertSame('AB-1', $purchase->refresh()->supplier_reference);
    }

    public function test_pdf_ist_gueltig_und_bricht_um(): void
    {
        $pdf = (new PdfDocument('Prüfung (ä)'))->table([['Text', 80, false], ['Zahl', 20, true]], array_fill(0, 90, [str_repeat('Käse \\ (gross) ', 12), '1’000.00']))->paragraph(str_repeat('x', 400))->output();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertGreaterThan(3, preg_match_all('#/Type /Page /#', $pdf));
        $this->assertStringContainsString('\\\\ \\(gross\\)', $pdf);
        // jede Angabe im Verzeichnis zeigt auf ihr Objekt
        $this->assertSame(1, preg_match('/startxref\n(\d+)\n/', $pdf, $start));
        preg_match_all('/^(\d{10}) 00000 n $/m', substr($pdf, (int) ($start[1] ?? 0)), $offsets);
        foreach ($offsets[1] as $i => $offset) {
            $this->assertStringStartsWith(($i + 1).' 0 obj', substr($pdf, (int) $offset, 12));
        }
    }

    /** @return array{int, int} */
    private function reservedAndSpent(Budget $budget): array
    {
        $props = BudgetState::of($budget)->props();

        return [$props['reserved_cents'], $props['spent_cents']];
    }

    /**
     * Alle offenen Positionen der Bestellungen bestellen, zum freigegebenen oder zu einem anderen Preis.
     *
     * @param  list<Order>  $orders
     * @return TestResponse<Response>
     */
    private function purchase(array $orders, ?int $cents = null): TestResponse
    {
        $prices = [];
        foreach ($orders as $order) {
            foreach ($order->items()->whereColumn('cancelled_quantity', '<', 'quantity')->get() as $item) {
                $prices[$item->id] = number_format(($cents ?? $item->unit_price_cents) / 100, 2, '.', '');
            }
        }

        return $this->store($prices);
    }

    /**
     * @param  array<string, mixed>  $prices
     * @return TestResponse<Response>
     */
    private function store(array $prices): TestResponse
    {
        return $this->post('/einkauf/bestellungen', ['supplier_id' => $this->supplier->id, 'ordered_on' => LocalDate::today(), 'prices' => $prices]);
    }

    /**
     * @param  array<string, int>  $quantities
     * @return array{quantities: array<string, int>, received_on: string}
     */
    private function delivery(array $quantities): array
    {
        return ['quantities' => $quantities, 'received_on' => LocalDate::today()];
    }

    private function receiveAll(PurchaseOrder $purchase): void
    {
        $quantities = $purchase->items()->pluck('quantity', 'id')->all();
        $this->post("/einkauf/bestellungen/{$purchase->id}/lieferung", $this->delivery($quantities))->assertSessionHasNoErrors();
    }

    /** @return TestResponse<Response> */
    private function invoice(string $purchase, int $cents, int $version = 0, ?string $budget = null): TestResponse
    {
        return $this->put("/einkauf/bestellungen/{$purchase}/rechnungen/".($budget ?? $this->budget->id), ['invoice_number' => 'R-1', 'invoiced_on' => LocalDate::today(), 'amount' => number_format($cents / 100, 2, '.', ''), 'lock_version' => $version]);
    }

    /** @param  list<array{0: int, 1: int, 2?: string}>  $items  Menge, Preis in Rappen, Bezeichnung */
    private function order(array $items, ?User $requester = null, ?Budget $budget = null): Order
    {
        $budget ??= $this->budget;
        $order = Order::query()->create(['organization_id' => $budget->organization_id, 'requested_by_id' => ($requester ?? $this->account())->id, 'number' => sprintf('2026-%04d', Order::query()->count() + 1), 'budget_id' => $budget->id, 'delivery_unit_id' => $budget->unit_id, 'reason' => 'Für den Unterricht', 'status' => 'approved', 'submitted_at' => now()]);
        foreach ($items as $item) {
            $isWish = isset($item[2]);
            $order->items()->create(['organization_id' => $budget->organization_id, 'product_id' => $isWish || $budget->organization_id !== $this->supplier->organization_id ? null : $this->product()->id, 'name' => $item[2] ?? 'Kopfhörer', 'quantity' => $item[0], 'unit_price_cents' => $item[1], 'vat_rate_basis_points' => 810, 'is_free_request' => $isWish]);
        }

        return $order->refresh();
    }

    private function product(): Product
    {
        $category = ProductCategory::query()->firstOrCreate(['name' => 'Geräte'], ['position' => 1]);

        return Product::query()->firstOrCreate(['article_number' => 'KH-1'], ['supplier_id' => $this->supplier->id, 'category_id' => $category->id, 'name' => 'Kopfhörer', 'product_type' => 'accessory', 'price_cents' => 1_000, 'vat_code' => 'standard']);
    }

    private function budget(string $name = 'ICT-Geräte', ?Organization $organization = null): Budget
    {
        $owner = $organization === null ? [] : ['organization_id' => $organization->id];
        $house = OrganizationUnit::query()->create(['unit_type' => 'school_house', 'name' => $name === 'ICT-Geräte' ? 'Haus Dorf' : "Haus {$name}", ...$owner]);

        return Budget::query()->create(['unit_id' => $house->id, 'name' => $name, 'valid_from' => '2026-01-01', 'valid_until' => '2099-12-31', 'amount_cents' => 100_000_000, ...$owner]);
    }
}
