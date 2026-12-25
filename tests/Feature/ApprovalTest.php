<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Budget;
use App\Models\BudgetApprover;
use App\Models\Order;
use App\Models\Organization;
use App\Models\OrganizationUnit;
use App\Models\User;
use App\Orders\BudgetState;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Page;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\SoftPasskey;

/** Freigabe in ein oder zwei Stufen und Budgetstand (KONZEPT-SHOP Kapitel 2 bis 5, #25); alle Angaben sind erfunden. */
final class ApprovalTest extends ShopTestCase
{
    /** Passkey der zuletzt angemeldeten freigebenden Person */
    private SoftPasskey $passkey;

    public function test_unter_der_grenze_genuegt_eine_person_genau_an_der_grenze_braucht_es_zwei(): void
    {
        $budget = $this->budget();
        [$below, $limit] = [$this->order($budget, 99_999), $this->order($budget, 100_000)];
        $this->approver($budget, 'second', $second = $this->account());
        $first = $this->signedInApprover($budget);
        $this->get('/freigaben')->assertInertia(fn (Page $page) => $page->component('freigaben/liste')->has('open', 2)->where('open.0.is_my_turn', true)->where('counts.approvals', 2));
        $this->get("/freigaben/{$below->id}")->assertInertia(fn (Page $page) => $page->where('needsSecond', false)->where('exceeds', false)->where('isMyTurn', true));
        $this->decide($below)->assertRedirect('/freigaben')->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Approved, $below->refresh()->status);
        $this->assertLogged('order.approved', ['order_id' => $below->id, 'level' => 'first']);

        $this->get("/freigaben/{$limit->id}")->assertInertia(fn (Page $page) => $page->where('needsSecond', true));
        $this->decide($limit)->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Submitted, $limit->refresh()->status);
        // dieselbe Person entscheidet nie zweimal, auch nicht, wenn sie beide Stufen hat
        $this->approver($budget, 'second', $first);
        $this->get("/freigaben/{$limit->id}")->assertInertia(fn (Page $page) => $page->where('isMyTurn', false)->where('isMissingApprover', false));
        $this->decide($limit)->assertForbidden();
        $this->post('/abmelden');

        $this->signIn($this->withPasskey($second))->assertOk();
        $this->decide($limit)->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Approved, $limit->refresh()->status);
        $this->assertSame([$first->id, $second->id], $limit->decisions()->pluck('decided_by_id')->all());
        // ein freigegebener Betrag lässt sich nicht nochmals entscheiden
        $this->decide($limit, 'rejected', 'Doch nicht')->assertSessionHasErrors('lock_version');
        $this->assertSame(OrderStatus::Approved, $limit->refresh()->status);
    }

    public function test_die_eigene_bestellung_gibt_jemand_anderes_frei(): void
    {
        $budget = $this->budget();
        $me = $this->signedInApprover($budget);
        $own = $this->order($budget, 5_000, $me);
        $this->get('/freigaben')->assertInertia(fn (Page $page) => $page->has('open', 0)->where('counts.approvals', 0));
        $this->get("/freigaben/{$own->id}")->assertNotFound();
        $this->decide($own)->assertNotFound();
        $this->post('/abmelden');

        // SH7: Wer bestellt, ist die einzige Person der ersten Stufe; dann entscheidet die zweite
        $this->signedInApprover($budget, 'second');
        $this->decide($own)->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Approved, $own->refresh()->status);
    }

    public function test_die_zweite_stufe_wartet_auf_die_erste(): void
    {
        $budget = $this->budget();
        $this->approver($budget, 'first', $this->account());
        $order = $this->order($budget, 5_000);
        $this->signedInApprover($budget, 'second');
        $this->get('/freigaben')->assertInertia(fn (Page $page) => $page->has('open', 1)->where('open.0.is_my_turn', false)->where('counts.approvals', 0));
        $this->decide($order)->assertForbidden();
        $this->assertSame(OrderStatus::Submitted, $order->refresh()->status);
    }

    public function test_ueber_dem_budget_braucht_es_zwei_personen_und_gruende(): void
    {
        $budget = $this->budget(10_000);
        [$one, $two] = [$this->order($budget, 6_000), $this->order($budget, 6_000)];
        $this->approver($budget, 'second', $second = $this->account());
        $this->signedInApprover($budget);
        $this->assertSame(['amount_cents' => 10_000, 'requested_cents' => 12_000, 'reserved_cents' => 0, 'spent_cents' => 0, 'available_cents' => 10_000], BudgetState::of($budget)->props());
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            if (str_contains($query->sql, 'for update')) {
                $queries[] = $query->sql;
            }
        });
        $this->decide($one)->assertSessionHasNoErrors();
        // das Budget ist vor der Bestellung gesperrt: zwei gleichzeitige Freigaben laufen nacheinander
        $locks = array_values(array_filter($queries, fn (string $sql): bool => preg_match('/from "(budgets|orders)"/', $sql) === 1));
        $this->assertStringContainsString('from "budgets"', $locks[0]);
        $this->assertStringContainsString('from "orders"', $locks[1]);
        $this->assertSame([6_000, 6_000, 4_000], [BudgetState::of($budget)->requested, BudgetState::of($budget)->reserved, BudgetState::of($budget)->available()]);

        $this->get("/freigaben/{$two->id}")->assertInertia(fn (Page $page) => $page->where('exceeds', true)->where('needsSecond', true)->where('budget.available_cents', 4_000));
        $this->decide($two)->assertSessionHasErrors('reason');
        $this->decide($two, reason: 'Ersatz ist dringend')->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Submitted, $two->refresh()->status);
        $this->post('/abmelden');
        $this->signIn($this->withPasskey($second))->assertOk();
        $this->decide($two)->assertSessionHasErrors('reason');
        $this->decide($two, reason: 'Einverstanden')->assertSessionHasNoErrors();
        $this->assertSame([OrderStatus::Approved, -2_000], [$two->refresh()->status, BudgetState::of($budget)->available()]);
        $this->get('/budgets')->assertInertia(fn (Page $page) => $page->has('budgets', 1)->where('budgets.0.reserved_cents', 12_000)->where('budgets.0.available_cents', -2_000));
        $this->assertStringNotContainsString('dringend', (string) DB::table('security_events')->pluck('details')->implode(''));
    }

    public function test_nach_einer_rueckfrage_beginnt_die_freigabe_von_vorn(): void
    {
        $budget = $this->budget();
        $requester = $this->account();
        $order = $this->order($budget, 200_000, $requester);
        $this->approver($budget, 'second', $second = $this->account());
        $this->signedInApprover($budget);
        $this->decide($order)->assertSessionHasNoErrors();
        $this->post('/abmelden');
        $this->signIn($this->withPasskey($second))->assertOk();
        $this->decide($order, 'returned')->assertSessionHasErrors('reason');
        $this->decide($order, 'returned', 'Wozu so viele?')->assertSessionHasNoErrors();
        $this->assertSame([OrderStatus::Returned, null], [$order->refresh()->status, $order->awaiting_since]);
        $this->post('/abmelden');

        $this->signIn($this->withPasskey($requester))->assertOk();
        $page = $this->get("/bestellungen/{$order->id}")->assertInertia(fn (Page $page) => $page->where('questions.1.reason', 'Wozu so viele?')->where('questions.1.from', 'Zweite Freigabe')->where('isEditable', true));
        $this->assertStringNotContainsString($second->id, (string) $page->getContent());
        $this->put("/bestellungen/{$order->id}", ['budget_id' => $budget->id, 'delivery_unit_id' => $order->delivery_unit_id, 'reason' => 'Für zwei Klassen', 'submit' => true, 'total_cents' => 200_000])->assertSessionHasNoErrors();
        $this->assertSame([OrderStatus::Submitted, 2], [$order->refresh()->status, $order->round]);
        $this->post('/abmelden');

        // die frühere Freigabe zählt nicht mehr: Die erste Stufe ist wieder an der Reihe
        $this->signIn($this->passkey)->assertOk();
        $this->get("/freigaben/{$order->id}")->assertInertia(fn (Page $page) => $page->where('isMyTurn', true)->has('decisions', 2));
        $this->decide($order, 'rejected', 'Kein Bedarf')->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Rejected, $order->refresh()->status);
        $this->assertLogged('order.rejected', ['order_id' => $order->id, 'level' => 'first']);
        $this->assertSame(0, BudgetState::of($budget)->requested);
    }

    public function test_entschieden_wird_nur_was_man_gesehen_hat(): void
    {
        $budget = $this->budget();
        $order = $this->order($budget, 5_000);
        $this->signedInApprover($budget);
        $this->post("/freigaben/{$order->id}/entscheid", ['decision' => 'approved', 'lock_version' => $order->lock_version - 1])->assertSessionHasErrors('lock_version');
        $this->post("/freigaben/{$order->id}/entscheid", ['decision' => 'unsinn', 'lock_version' => $order->lock_version])->assertSessionHasErrors('decision');
        foreach (['completing', 'returned', 'withdrawn', 'rejected', 'draft'] as $status) {
            $order->update(['status' => $status]);
            $this->decide($order)->assertNotFound();
            $this->assertSame($status, $order->refresh()->status->value);
        }
        $this->assertSame(0, $order->decisions()->count());

        $order->update(['status' => 'submitted']);
        $this->travel(11)->minutes();
        $this->from("/freigaben/{$order->id}")->decide($order->refresh())->assertRedirect('/bestaetigen');
        $this->assertSame(OrderStatus::Submitted, $order->refresh()->status);
    }

    public function test_wer_was_sieht(): void
    {
        $budget = $this->budget();
        $order = $this->order($budget, 5_000);
        $foreign = $this->order($this->budget(name: 'Anderes Budget'), 5_000);
        $visible = fn (string $status): int => $order->update(['status' => $status]) ? $this->get("/freigaben/{$order->id}")->getStatusCode() : 0;
        foreach ([Role::Reader, Role::Editor, Role::Finance, Role::Admin] as $role) {
            $this->signedIn($role);
            $this->get('/freigaben')->assertForbidden();
            $this->get("/freigaben/{$order->id}")->assertForbidden();
            $this->decide($order)->assertForbidden();
            $this->post('/freigaben/text-entfernen', ['number' => $order->number, 'text' => 'reason'])->assertForbidden();
            $this->post('/abmelden');
        }

        $me = $this->signedInApprover($budget);
        $this->get("/freigaben/{$foreign->id}")->assertNotFound();
        $this->decide($foreign)->assertNotFound();
        foreach (['submitted' => 200, 'approved' => 200, 'ordered' => 200, 'partially_received' => 200, 'received' => 200, 'cancelled' => 200, 'returned' => 404, 'draft' => 404, 'completing' => 404, 'withdrawn' => 404, 'rejected' => 404] as $status => $code) {
            $this->assertSame($code, $visible($status), $status);
        }
        $order->decisions()->create(['level' => 'first', 'decision' => 'returned', 'decided_by_id' => $me->id, 'reason' => 'Wozu?', 'amount_cents' => 5_000]);
        $this->assertSame([200, 200, 404], [$visible('withdrawn'), $visible('rejected'), $visible('completing')]);
        // «returned» sehen alle Zuständigen, wenn die Rückfrage von ihnen kam, nicht vom Einkauf und nicht nach einem neuen Budget
        $this->assertSame(200, $visible('returned'));
        $budgetId = $order->budget_id;
        $next = $this->budget(name: 'Neues Budget');
        $this->approver($next, 'first', $me);
        $order->decisions()->update(['decided_by_id' => $this->account()->id]);
        $order->update(['budget_id' => $next->id]);
        $this->assertSame(404, $visible('returned'));
        $order->decisions()->update(['decided_by_id' => $me->id, 'level' => 'completing']);
        $order->update(['budget_id' => $budgetId]);
        $this->get("/freigaben/{$order->id}")->assertNotFound();
        $visible('approved');

        // endet die Zuständigkeit, endet der Zugriff
        BudgetApprover::query()->update(['valid_until' => now()->subDay()->toDateString()]);
        $this->get("/freigaben/{$order->id}")->assertForbidden();
        $this->approver($this->budget(name: 'Drittes Budget'), 'first', $me);
        $this->get("/freigaben/{$order->id}")->assertNotFound();
    }

    public function test_schulen_bleiben_getrennt(): void
    {
        $there = $this->otherOrganization();
        $foreign = $this->order($this->budget(organization: $there), 5_000, $this->account(organization: $there));
        $this->signedInApprover($this->budget());
        $this->get('/freigaben')->assertInertia(fn (Page $page) => $page->has('open', 0)->has('earlier', 0));
        $this->get("/freigaben/{$foreign->id}")->assertNotFound();
        $this->decide($foreign)->assertNotFound();
        $this->post('/freigaben/text-entfernen', ['number' => $foreign->number, 'text' => 'reason'])->assertSessionHasErrors('number');
        $this->assertSame('Für den Unterricht', DB::table('orders')->where('id', $foreign->id)->value('reason'));
    }

    public function test_text_entfernen_leert_ihn_ueberall(): void
    {
        $budget = $this->budget();
        $order = $this->order($budget, 5_000);
        $order->update(['reason' => 'Heikel A']);
        $order->items()->create(['name' => 'Heikel B', 'quantity' => 1, 'unit_price_cents' => 100, 'is_free_request' => true]);
        $order->decisions()->create(['level' => 'completing', 'decision' => 'returned', 'reason' => 'Heikel C', 'amount_cents' => 5_100]);
        $order->update(['status' => 'withdrawn', 'cancel_reason' => 'Heikel D']);
        $other = $this->order($this->budget(name: 'Anderes Budget'), 5_000);
        $me = $this->signedInApprover($budget);
        $url = '/freigaben/text-entfernen';
        // auch in einem Zustand, den die Person nicht lesen darf; fremde Budgets bleiben zu
        $this->get("/freigaben/{$order->id}")->assertNotFound();
        $this->post($url, ['number' => $other->number, 'text' => 'reason'])->assertSessionHasErrors('number');
        $this->post($url, ['number' => $order->number, 'text' => 'number'])->assertSessionHasErrors('text');
        $own = $this->order($budget, 5_000, $me);
        $own->decisions()->create(['level' => 'first', 'decision' => 'approved', 'reason' => 'Bleibt', 'amount_cents' => 5_000]);
        $this->post($url, ['number' => $own->number, 'text' => 'decisions'])->assertSessionHasErrors('text');
        $this->assertSame('Bleibt', $own->decisions()->sole()->reason);
        foreach (['reason', 'wishes', 'decisions'] as $text) {
            $this->post($url, ['number' => $order->number, 'text' => $text])->assertRedirect('/freigaben')->assertSessionHasNoErrors();
            $this->assertLogged('order.text_erased', ['order_id' => $order->id, 'text' => $text]);
        }
        foreach (['orders', 'order_items', 'order_decisions', 'data_changes', 'security_events'] as $table) {
            $this->assertStringNotContainsString('Heikel', (string) DB::table($table)->get()->toJson(), $table);
        }
        $this->assertSame('Für den Unterricht', $other->refresh()->reason);
        $this->assertSame(1, $order->items()->where('name', 'Kopfhörer')->count());
    }

    public function test_ueberfaellig_nach_fuenf_arbeitstagen(): void
    {
        // Mittwoch; das Wochenende zählt nicht
        $this->travelTo('2026-12-02 10:00');
        $budget = $this->budget();
        $this->order($budget, 5_000);
        $me = $this->account();
        $this->approver($budget, 'first', $me);
        $passkey = $this->withPasskey($me);
        foreach (['2026-12-08 10:00' => false, '2026-12-09 10:00' => true] as $time => $isOverdue) {
            $this->travelTo($time);
            $this->signIn($passkey)->assertOk();
            $this->get('/freigaben')->assertInertia(fn (Page $page) => $page->where('open.0.is_overdue', $isOverdue));
            $this->post('/abmelden');
        }
    }

    public function test_die_grenze_stellt_die_administration_ein(): void
    {
        $budget = $this->budget();
        $order = $this->order($budget, 5_000);
        $this->signedIn(Role::Editor);
        $limits = ['second_approval_cents' => '1000.00', 'price_rise_percent' => '10', 'price_rise_cents' => '50.00', 'tender_hint_cents' => '100000.00'];
        $this->put('/admin/system/grenzen', $limits)->assertForbidden();
        $this->post('/abmelden');
        $this->signedIn(Role::Admin);
        $this->get('/admin/system')->assertInertia(fn (Page $page) => $page->where('limits', $limits));
        $this->put('/admin/system/grenzen', ['second_approval_cents' => '-5', 'price_rise_percent' => '101'] + $limits)->assertSessionHasErrors(['second_approval_cents', 'price_rise_percent']);
        $this->put('/admin/system/grenzen', ['second_approval_cents' => ['1'], 'price_rise_percent' => ['1']] + $limits)->assertSessionHasErrors(['second_approval_cents', 'price_rise_percent']);
        $this->put('/admin/system/grenzen', ['second_approval_cents' => '50'] + $limits)->assertSessionHasNoErrors();
        $this->assertLogged('order.limit_changed', ['limit' => 'second_approval_cents', 'old' => 100_000, 'new' => 5_000]);
        $this->travel(11)->minutes();
        $this->put('/admin/system/grenzen', ['second_approval_cents' => '9999'] + $limits)->assertRedirect('/bestaetigen');
        $this->post('/abmelden');

        $this->signedInApprover($budget);
        $this->decide($order)->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Submitted, $order->refresh()->status);
        $this->get("/freigaben/{$order->id}")->assertInertia(fn (Page $page) => $page->where('isMissingApprover', true));
    }

    /** @return TestResponse<Response> */
    private function decide(Order $order, string $decision = 'approved', ?string $reason = null): TestResponse
    {
        return $this->post("/freigaben/{$order->id}/entscheid", ['decision' => $decision, 'reason' => $reason, 'lock_version' => $order->refresh()->lock_version]);
    }

    private function signedInApprover(Budget $budget, string $level = 'first'): User
    {
        $user = $this->account();
        $this->approver($budget, $level, $user);
        $this->passkey = $this->withPasskey($user);
        $this->signIn($this->passkey)->assertOk();

        return $user;
    }

    private function approver(Budget $budget, string $level, User $user): void
    {
        BudgetApprover::query()->create(['budget_id' => $budget->id, 'user_id' => $user->id, 'level' => $level, 'valid_from' => '2026-01-01', 'valid_until' => '2099-12-31']);
    }

    private function order(Budget $budget, int $cents, ?User $requester = null): Order
    {
        $order = Order::query()->create(['organization_id' => $budget->organization_id, 'requested_by_id' => ($requester ?? $this->account())->id, 'number' => sprintf('2026-%04d', Order::query()->count() + 1), 'budget_id' => $budget->id, 'delivery_unit_id' => $budget->unit_id, 'reason' => 'Für den Unterricht', 'status' => 'submitted', 'submitted_at' => now(), 'awaiting_since' => now()]);
        $order->items()->create(['organization_id' => $budget->organization_id, 'name' => 'Kopfhörer', 'quantity' => 1, 'unit_price_cents' => $cents, 'vat_rate_basis_points' => 810]);

        return $order->refresh();
    }

    private function budget(int $cents = 1_000_000, string $name = 'ICT-Geräte', ?Organization $organization = null): Budget
    {
        $owner = $organization === null ? [] : ['organization_id' => $organization->id];
        $house = OrganizationUnit::query()->create(['unit_type' => 'school_house', 'name' => "Haus {$name}", ...$owner]);

        return Budget::query()->create(['unit_id' => $house->id, 'name' => $name, 'valid_from' => '2026-01-01', 'valid_until' => '2099-12-31', 'amount_cents' => $cents, ...$owner]);
    }
}
