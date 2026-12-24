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
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

/** Warenkorb, Klassenbestellung und freie Wünsche (KONZEPT-SHOP Kapitel 2, #24); alle Angaben sind erfunden. */
final class OrderTest extends ShopTestCase
{
    public function test_klassenbestellung_rechnet_die_mengen_aus_der_anzahl(): void
    {
        $class = $this->unit('class', '5a');
        $headset = $this->product();
        $me = $this->signedIn();
        $this->add($headset, ['quantity' => 2]);
        $cart = Order::query()->sole();
        $item = $cart->items()->sole();
        $perPupil = ['is_per_pupil' => true, 'per_pupil' => 2, 'spare_quantity' => 3];
        $this->put("/bestellungen/positionen/{$item->id}", $perPupil)->assertSessionHasErrors('is_per_pupil');

        $this->put("/bestellungen/{$cart->id}/klasse", ['class_unit_id' => $class->id])->assertSessionHasErrors('pupil_count');
        $this->put("/bestellungen/{$cart->id}/klasse", ['class_unit_id' => $class->id, 'pupil_count' => 22])->assertSessionHasNoErrors();
        $this->assertSame(2, $item->refresh()->quantity, 'eine feste Menge bleibt');
        $this->put("/bestellungen/positionen/{$item->id}", $perPupil)->assertSessionHasNoErrors();
        $this->assertSame(47, $item->refresh()->quantity);
        $this->put("/bestellungen/{$cart->id}/klasse", ['class_unit_id' => $class->id, 'pupil_count' => 20])->assertSessionHasNoErrors();
        $this->assertSame(43, $item->refresh()->quantity);
        $this->put("/bestellungen/positionen/{$item->id}", ['is_per_pupil' => true, 'per_pupil' => 100, 'spare_quantity' => 1000])->assertSessionHasNoErrors();
        $this->put("/bestellungen/{$cart->id}/klasse", ['class_unit_id' => $class->id, 'pupil_count' => 500])->assertSessionHasErrors('per_pupil');
        $this->assertSame([3000, 20], [$item->refresh()->quantity, $cart->refresh()->pupil_count]);
        // ohne Klasse bleibt die Menge als feste Zahl
        $this->put("/bestellungen/{$cart->id}/klasse", ['class_unit_id' => null, 'pupil_count' => null])->assertSessionHasNoErrors();
        $this->assertSame([3000, null], [$item->refresh()->quantity, $item->per_pupil]);
        $this->assertSame($me->id, $cart->refresh()->requested_by_id);
    }

    public function test_einreichen_verlangt_alle_angaben_und_haelt_preise_fest(): void
    {
        $product = $this->product();
        [$budget, $house] = $this->budget();
        $old = $this->budget('Altes Budget', '2025-01-01', '2025-12-31')[0];
        $this->signedIn();
        $this->add($product, ['quantity' => 2]);
        $this->add($product, ['quantity' => 1]);
        $cart = Order::query()->sole();
        $this->assertSame(3, $cart->items()->sole()->quantity);
        $url = "/bestellungen/{$cart->id}";
        $values = ['budget_id' => $budget->id, 'delivery_unit_id' => $house->id, 'reason' => 'Für den Unterricht', 'submit' => true, 'total_cents' => 7350];

        $this->put($url, ['submit' => true])->assertSessionHasErrors(['budget_id', 'delivery_unit_id', 'reason']);
        $this->put($url, [...$values, 'budget_id' => $old->id])->assertSessionHasErrors('budget_id');
        $this->put($url, [...$values, 'delivery_unit_id' => $this->unit('department', 'Musik')->id])->assertSessionHasErrors('delivery_unit_id');
        $product->update(['price_cents' => 3000]);
        $this->put($url, $values)->assertSessionHasErrors('items');
        $this->assertSame([OrderStatus::Draft, null], [$cart->refresh()->status, $cart->number]);
        $this->get('/warenkorb')->assertInertia(fn (Page $page) => $page->component('bestellungen/bestellung')->where('order.total_cents', 9000)->where('isEditable', true)->has('budgets', 1));
        $this->put($url, [...$values, 'total_cents' => 9000])->assertRedirect($url)->assertSessionHasNoErrors();
        $year = now('Europe/Zurich')->year;
        $this->assertSame([OrderStatus::Submitted, "{$year}-0001"], [$cart->refresh()->status, $cart->number]);

        // eine spätere Änderung im Katalog ändert die Bestellung nicht
        $product->update(['price_cents' => 9900, 'name' => 'Neuer Name']);
        $this->get($url)->assertInertia(fn (Page $page) => $page->where('order.total_cents', 9000)->where('items.0.name', 'Kopfhörer')->where('items.0.vat_rate_basis_points', 810)->where('isEditable', false)->has('budgets', 0));
        $this->get('/warenkorb')->assertInertia(fn (Page $page) => $page->where('order', null));
        $this->get('/bestellungen')->assertInertia(fn (Page $page) => $page->has('orders', 1)->where('orders.0.status_label', 'Wartet auf Freigabe'));

        $supplier = $product->supplier;
        $this->add($product, ['quantity' => 1]);
        $second = Order::query()->whereKeyNot($cart->id)->sole();
        $supplier->update(['is_active' => false]);
        $this->put("/bestellungen/{$second->id}", [...$values, 'total_cents' => 9900])->assertSessionHasErrors('items');
        $supplier->update(['is_active' => true]);
        $this->put("/bestellungen/{$second->id}", [...$values, 'total_cents' => 9900])->assertSessionHasNoErrors();
        $this->assertSame("{$year}-0002", $second->refresh()->number);
        // Freitext steht nie in der Historie
        $this->assertStringNotContainsString('Unterricht', (string) DB::table('data_changes')->pluck('changes')->implode(''));
    }

    public function test_nach_dem_einreichen_aendert_niemand_mehr_etwas(): void
    {
        $order = $this->submitted($this->signedIn());
        $item = $order->items()->sole();
        $url = "/bestellungen/{$order->id}";
        $this->put($url, ['reason' => 'anders'])->assertSessionHasErrors('lock_version');
        $this->put("{$url}/klasse", [])->assertSessionHasErrors('lock_version');
        $this->put("/bestellungen/positionen/{$item->id}", ['quantity' => 99])->assertSessionHasErrors('lock_version');
        $this->delete("/bestellungen/positionen/{$item->id}")->assertSessionHasErrors('lock_version');
        $this->post('/bestellungen/positionen', ['order_id' => $order->id, 'name' => 'Noch etwas', 'price' => '1', 'quantity' => 1])->assertSessionHasErrors('lock_version');
        $this->delete('/warenkorb');
        $this->assertSame([1, 2, 'Für den Unterricht'], [OrderItem::query()->count(), $item->refresh()->quantity, $order->refresh()->reason]);
    }

    public function test_zurueckziehen_und_nochmals_bestellen(): void
    {
        $order = $this->submitted($this->signedIn());
        $url = "/bestellungen/{$order->id}";
        $this->post("{$url}/zurueckziehen")->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Withdrawn, $order->refresh()->status);
        $this->post("{$url}/zurueckziehen")->assertSessionHasErrors('lock_version');

        $gone = $this->product('Alter Artikel', 'ALT-1');
        $order->items()->create(['product_id' => $gone->id, 'name' => 'Alter Artikel', 'quantity' => 1, 'unit_price_cents' => 100]);
        $order->items()->create(['name' => 'Rotes Tuch', 'quantity' => 1, 'unit_price_cents' => 500, 'vat_rate_basis_points' => 810, 'is_free_request' => true]);
        $gone->update(['is_active' => false]);
        Product::query()->where('article_number', 'KH-1')->sole()->update(['price_cents' => 2600]);
        $this->post("{$url}/nochmals")->assertRedirect('/warenkorb')->assertSessionHas('status', fn (string $status): bool => str_contains($status, '1 Artikel gibt es nicht mehr'));
        $cart = Order::query()->where('status', OrderStatus::Draft)->sole();
        $this->assertSame(['Kopfhörer' => 2600, 'Rotes Tuch' => 500], $cart->items()->pluck('unit_price_cents', 'name')->all());
        $this->assertTrue($cart->hasOpenRequests(), 'ein freier Wunsch geht nochmals zum Einkauf');
        $this->assertSame([null, null], [$cart->reason, $cart->budget_id]);

        $this->delete('/warenkorb')->assertRedirect('/warenkorb');
        $this->assertModelMissing($cart);
        // der Warenkorb hinterlässt keine Spur, auch nicht in der Historie
        $this->assertFalse(DB::table('data_changes')->whereIn('subject_type', ['orders', 'order_items'])->where('subject_id', '<>', $order->id)->whereNotIn('subject_id', $order->items()->pluck('id'))->exists());
        $this->assertTrue(DB::table('data_changes')->where('subject_type', 'orders')->where('subject_id', $order->id)->exists());
    }

    public function test_freier_wunsch_geht_zuerst_an_den_einkauf(): void
    {
        [$budget, $house] = $this->budget();
        $requester = $this->account();
        $requester->update(['name' => 'Rahel Beispiel']);
        $passkey = $this->withPasskey($requester);
        $this->signIn($passkey)->assertOk();
        $this->post('/bestellungen/positionen', ['name' => 'Mikroskop mit Kamera', 'price' => 'viel', 'quantity' => 1])->assertSessionHasErrors('price');
        $this->post('/bestellungen/positionen', ['name' => 'Mikroskop mit Kamera', 'price' => '400', 'quantity' => 2])->assertSessionHasNoErrors();
        $order = Order::query()->sole();
        $item = $order->items()->sole();
        $values = ['budget_id' => $budget->id, 'delivery_unit_id' => $house->id, 'reason' => 'Geheime Begründung', 'submit' => true, 'total_cents' => 80000];
        $this->put("/bestellungen/{$order->id}", $values)->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Completing, $order->refresh()->status);
        $this->get('/einkauf/wuensche')->assertForbidden();
        $this->post('/abmelden');

        $this->signedIn(Role::Editor);
        $url = "/einkauf/wuensche/{$order->id}";
        $this->get('/einkauf/wuensche')->assertInertia(fn (Page $page) => $page->has('orders', 1)->where('orders.0.open_count', 1)->where('counts.requests', 1));
        $content = (string) $this->get($url)->assertOk()->getContent();
        foreach (['Geheime Begründung', $requester->name, $requester->id] as $hidden) {
            $this->assertStringNotContainsString($hidden, html_entity_decode($content));
        }
        $this->get("/bestellungen/{$order->id}")->assertNotFound();
        $this->post("{$url}/weitergeben")->assertSessionHasErrors('items');
        $this->post("{$url}/rueckfrage", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post("{$url}/rueckfrage", ['reason' => 'Welche Vergrösserung?'])->assertSessionHasNoErrors();
        $this->assertLogged('order.returned', ['order_id' => $order->id, 'level' => 'completing']);
        $this->get($url)->assertNotFound();
        $editor = auth()->id();
        $this->post('/abmelden');

        // Rückfrage beantworten: anpassen und neu einreichen, die Nummer bleibt
        $this->signIn($passkey)->assertOk();
        $page = $this->get("/bestellungen/{$order->id}")->assertInertia(fn (Page $page) => $page->where('order.status', 'returned')->where('questions.0.reason', 'Welche Vergrösserung?')->where('questions.0.from', 'Einkauf')->where('counts.returned', 1));
        $this->assertStringNotContainsString((string) $editor, (string) $page->getContent());
        $this->put("/bestellungen/positionen/{$item->id}", ['name' => 'Mikroskop 400-fach', 'price' => '420', 'quantity' => 2])->assertSessionHasNoErrors();
        $this->add($this->product(), ['order_id' => $order->id, 'quantity' => 1]);
        $number = $order->number;
        $this->put("/bestellungen/{$order->id}", [...$values, 'total_cents' => 86450])->assertSessionHasNoErrors();
        $this->assertSame([OrderStatus::Completing, $number], [$order->refresh()->status, $order->number]);
        $this->post('/abmelden');

        $this->signedIn(Role::Editor);
        $catalogItem = $order->items()->where('is_free_request', false)->sole();
        $values = ['name' => 'Mikroskop Muster M4', 'price' => '431.50', 'vat_code' => 'standard'];
        $this->put("{$url}/positionen/{$catalogItem->id}", $values)->assertNotFound();
        $this->put("{$url}/positionen/{$item->id}", [...$values, 'vat_code' => 'unsinn'])->assertSessionHasErrors('vat_code');
        $this->put("{$url}/positionen/{$item->id}", $values)->assertSessionHasNoErrors();
        $this->post("{$url}/weitergeben")->assertRedirect('/einkauf/wuensche')->assertSessionHasNoErrors();
        $this->assertSame([OrderStatus::Submitted, 43150, 810], [$order->refresh()->status, $item->refresh()->unit_price_cents, $item->vat_rate_basis_points]);
        $this->put("{$url}/positionen/{$item->id}", $values)->assertNotFound();
    }

    public function test_jede_person_sieht_und_aendert_nur_die_eigenen(): void
    {
        $order = $this->submitted($this->account());
        $order->update(['status' => OrderStatus::Returned]);
        $item = $order->items()->sole();
        $this->get('/warenkorb')->assertRedirect('/anmelden');
        foreach ([Role::Reader, Role::Editor, Role::Finance, Role::Admin] as $role) {
            $this->signedIn($role);
            $this->get('/bestellungen')->assertInertia(fn (Page $page) => $page->has('orders', 0));
            $url = "/bestellungen/{$order->id}";
            $this->get($url)->assertNotFound();
            $this->put($url, ['reason' => 'fremd'])->assertNotFound();
            $this->put("{$url}/klasse", [])->assertNotFound();
            $this->post("{$url}/zurueckziehen")->assertNotFound();
            $this->post("{$url}/nochmals")->assertNotFound();
            $this->put("/bestellungen/positionen/{$item->id}", ['quantity' => 9])->assertNotFound();
            $this->delete("/bestellungen/positionen/{$item->id}")->assertNotFound();
            $this->post('/bestellungen/positionen', ['order_id' => $order->id, 'name' => 'x', 'price' => '1', 'quantity' => 1])->assertNotFound();
            $this->post('/abmelden');
        }
        $this->assertSame([1, 2, OrderStatus::Returned], [OrderItem::query()->count(), $item->refresh()->quantity, $order->refresh()->status]);
    }

    public function test_schulen_bleiben_getrennt(): void
    {
        $there = $this->otherOrganization();
        $foreignProduct = $this->product(organization: $there);
        [$foreignBudget, $foreignHouse] = $this->budget(organization: $there);
        $foreignClass = $this->unit('class', '5a', $there);
        $foreignOrder = Order::query()->create(['organization_id' => $there->id, 'number' => '2026-0001', 'budget_id' => $foreignBudget->id, 'delivery_unit_id' => $foreignHouse->id, 'requested_by_id' => $this->account(organization: $there)->id, 'status' => 'completing', 'submitted_at' => now()]);
        $this->signedIn(Role::Editor);
        $this->post('/bestellungen/positionen', ['product_id' => $foreignProduct->id, 'quantity' => 1])->assertNotFound();
        $this->add($this->product(), ['quantity' => 1]);
        $cart = Order::query()->sole();
        $this->put("/bestellungen/{$cart->id}", ['budget_id' => $foreignBudget->id, 'delivery_unit_id' => $foreignHouse->id])->assertSessionHasErrors(['budget_id', 'delivery_unit_id']);
        $this->put("/bestellungen/{$cart->id}/klasse", ['class_unit_id' => $foreignClass->id, 'pupil_count' => 20])->assertSessionHasErrors('class_unit_id');
        $this->get('/einkauf/wuensche')->assertInertia(fn (Page $page) => $page->has('orders', 0)->where('counts.requests', 0));
        $this->get("/einkauf/wuensche/{$foreignOrder->id}")->assertNotFound();
        $this->post("/einkauf/wuensche/{$foreignOrder->id}/weitergeben")->assertNotFound();

        $this->expectExceptionMessage('orders_organization_id_budget_id_foreign');
        $cart->update(['budget_id' => $foreignBudget->id]);
    }

    /** @param  array<string, mixed>  $values */
    private function add(Product $product, array $values): void
    {
        $this->post('/bestellungen/positionen', ['product_id' => $product->id, ...$values])->assertSessionHasNoErrors();
    }

    private function submitted(User $user): Order
    {
        [$budget, $house] = $this->budget();
        $order = Order::query()->create(['requested_by_id' => $user->id, 'number' => '2026-0100', 'budget_id' => $budget->id, 'delivery_unit_id' => $house->id, 'reason' => 'Für den Unterricht', 'status' => 'submitted', 'submitted_at' => now()]);
        $order->items()->create(['product_id' => $this->product()->id, 'name' => 'Kopfhörer', 'quantity' => 2, 'unit_price_cents' => 2450, 'vat_rate_basis_points' => 810]);

        return $order;
    }

    private function product(string $name = 'Kopfhörer', string $number = 'KH-1', ?Organization $organization = null): Product
    {
        $owner = $organization === null ? [] : ['organization_id' => $organization->id];
        $supplier = Supplier::query()->create(['name' => "Lieferant {$number}", ...$owner]);
        $category = ProductCategory::query()->create(['name' => "Kategorie {$number}", ...$owner]);

        return Product::query()->create(['supplier_id' => $supplier->id, 'category_id' => $category->id, 'article_number' => $number, 'name' => $name, 'product_type' => 'accessory', 'price_cents' => 2450, 'vat_code' => 'standard', ...$owner]);
    }

    /** @return array{Budget, OrganizationUnit} */
    private function budget(string $name = 'ICT-Geräte', ?string $from = null, ?string $until = null, ?Organization $organization = null): array
    {
        $house = $this->unit('school_house', "Haus {$name}", $organization);
        $today = now('Europe/Zurich')->toDateString();

        return [Budget::query()->create(['unit_id' => $house->id, 'name' => $name, 'valid_from' => $from ?? $today, 'valid_until' => $until ?? $today, 'amount_cents' => 1000000, ...($organization === null ? [] : ['organization_id' => $organization->id])]), $house];
    }

    private function unit(string $type, string $name, ?Organization $organization = null): OrganizationUnit
    {
        return OrganizationUnit::query()->create(['unit_type' => $type, 'name' => $name, 'school_year' => $type === 'class' ? '2026/27' : null, ...($organization === null ? [] : ['organization_id' => $organization->id])]);
    }
}
