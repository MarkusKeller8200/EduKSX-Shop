<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Budget;
use App\Models\BudgetApprover;
use App\Models\Organization;
use App\Models\OrganizationUnit;
use App\Models\User;
use EduKSX\Core\Security\SecurityRetention;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

/** Schulhäuser, Budgets und Zuständigkeiten (KONZEPT-SHOP Kapitel 4, #23); alle Angaben sind erfunden. */
final class BudgetTest extends ShopTestCase
{
    public function test_finanzen_legen_budgets_fuer_schulhaus_und_fachschaft_an(): void
    {
        $this->signedIn(Role::Finance);
        foreach ([['school_house', 'Dorf', null], ['department', 'Informatik', null], ['class', '5a', '2026/27']] as [$type, $name, $year]) {
            $this->post('/budgets/einheiten', ['unit_type' => $type, 'name' => $name, 'school_year' => $year])->assertSessionHasNoErrors();
        }
        $units = OrganizationUnit::query()->pluck('id', 'name');
        foreach (['Dorf', 'Informatik'] as $name) {
            $this->post('/budgets', $this->form($units[$name], ['name' => "Budget {$name}", 'amount' => "25'000"]))->assertSessionHasNoErrors();
        }
        $this->post('/budgets', $this->form($units['5a']))->assertSessionHasErrors('unit_id');
        $this->post('/budgets', $this->form($units['Dorf'], ['valid_until' => '2025-12-31', 'amount' => 'viel']))->assertSessionHasErrors(['valid_until', 'amount']);
        $this->post('/budgets/einheiten', ['unit_type' => 'class', 'name' => '5b', 'school_year' => '2026/28'])->assertSessionHasErrors('school_year');
        $this->post('/budgets/einheiten', ['unit_type' => 'school_house', 'name' => 'dorf'])->assertSessionHasErrors('name');

        $this->get('/budgets')->assertInertia(fn (Page $page) => $page->has('budgets', 2)->where('budgets.0.unit', 'Schulhaus Dorf')->where('budgets.0.amount_cents', 2500000)->where('budgets.0.approver_count', 0));
        $this->assertLogged('budget.created', ['budget_id' => Budget::query()->value('id')]);
    }

    public function test_zuordnen_warnt_unter_zwei_personen_und_gibt_das_recht(): void
    {
        $budget = $this->budget();
        $other = $this->budget(name: 'Anderes Budget');
        $first = $this->account();
        $second = $this->account();
        $this->assertFalse($this->canRead($first));
        $this->signedIn(Role::Finance);
        $url = "/budgets/{$budget->id}/zustaendige";
        $today = now('Europe/Zurich')->toDateString();

        $this->post($url, ['user_id' => $first->id, 'level' => 'first', 'valid_from' => $today, 'valid_until' => '2099-12-31'])->assertSessionHasNoErrors();
        $this->post($url, ['user_id' => $first->id, 'level' => 'second', 'valid_from' => $today, 'valid_until' => '2099-12-31'])->assertSessionHasNoErrors();
        $page = $this->get("/budgets/{$budget->id}")->assertInertia(fn (Page $page) => $page->where('activeCount', 1)->has('approvers', 2));
        $this->assertEqualsCanonicalizing([$first->id, $second->id], array_column($page->inertiaProps('people'), 'value'), 'ohne die eigene Person');
        $this->post($url, ['user_id' => $second->id, 'level' => 'first', 'valid_from' => $today, 'valid_until' => '2099-12-31'])->assertSessionHasNoErrors();
        $this->assertEquals([$budget->id => 2, $other->id => 0], array_column($this->get('/budgets')->inertiaProps('budgets'), 'approver_count', 'id'));
        $this->assertLogged('budget.approver_assigned', ['user_id' => $first->id, 'budget_id' => $budget->id]);
        $this->assertStringNotContainsString($first->id, (string) DB::table('data_changes')->where('subject_type', 'budget_approvers')->pluck('changes')->implode(''));

        // zuständig heisst: nur das eigene Budget lesen, ohne andere Namen, nichts ändern
        $this->post('/abmelden');
        $this->actingAs($first->refresh())->get('/budgets')->assertInertia(fn (Page $page) => $page->has('budgets', 1)->where('budgets.0.id', $budget->id)->where('budgets.0.approver_count', null));
        $this->get("/budgets/{$budget->id}")->assertForbidden();

        // ein gesperrtes Konto zählt nicht mehr
        $second->update(['disabled_at' => now()]);
        $this->assertSame(1, $budget->approvers()->current()->distinct()->count('user_id'));
    }

    public function test_niemand_ordnet_sich_selbst_zu_oder_aendert_das_eigene_budget(): void
    {
        $budget = $this->budget();
        $colleague = $this->account();
        $me = $this->signedIn(Role::Finance);
        $url = "/budgets/{$budget->id}/zustaendige";
        $this->post($url, ['user_id' => $me->id, 'level' => 'first', 'valid_from' => '2099-01-01', 'valid_until' => '2099-12-31'])->assertSessionHasErrors(['user_id' => 'Sie können sich nicht selbst zuordnen.']);

        $this->post($url, ['user_id' => strtoupper($me->id), 'level' => 'first', 'valid_from' => '2099-01-01', 'valid_until' => '2099-12-31'])->assertSessionHasErrors('user_id');
        $this->post($url, ['user_id' => [$me->id], 'level' => 'first', 'valid_from' => '2099-01-01', 'valid_until' => '2099-12-31'])->assertSessionHasErrors('user_id');
        $this->assertSame(0, BudgetApprover::query()->count());

        // schon eine künftige Zuständigkeit sperrt
        $mine = $this->assign($budget, $me, '2099-01-01');
        $this->put("/budgets/{$budget->id}", $this->form($budget->unit_id, ['lock_version' => 1]))->assertForbidden();
        $this->post($url, ['user_id' => $colleague->id, 'level' => 'first', 'valid_from' => '2099-01-01', 'valid_until' => '2099-12-31'])->assertForbidden();
        $this->delete("{$url}/{$mine->id}")->assertForbidden();
        $this->get("/budgets/{$budget->id}")->assertInertia(fn (Page $page) => $page->where('isInvolved', true)->has('people', 0));
        $this->assertSame([1, 1000000], [BudgetApprover::query()->count(), $budget->refresh()->amount_cents]);

        // eine beendete nicht mehr
        $mine->update(['valid_from' => '2020-01-01', 'valid_until' => '2020-12-31']);
        $this->put("/budgets/{$budget->id}", $this->form($budget->unit_id, ['amount' => '500', 'lock_version' => 1]))->assertSessionHasNoErrors();
        $this->assertSame(50000, $budget->refresh()->amount_cents);
        $this->assertLogged('budget.changed', ['budget_id' => $budget->id]);
    }

    public function test_zustaendigkeit_hat_beginn_und_ende(): void
    {
        $budget = $this->budget();
        $person = $this->account();
        $this->signedIn(Role::Finance);
        $url = "/budgets/{$budget->id}/zustaendige";
        $today = now('Europe/Zurich');
        $yesterday = $today->subDay()->toDateString();
        $values = ['user_id' => $person->id, 'level' => 'first', 'valid_from' => $today->toDateString(), 'valid_until' => '2099-12-31'];

        $this->post($url, [...$values, 'valid_from' => $yesterday])->assertSessionHasErrors('valid_from');
        $this->post($url, [...$values, 'valid_until' => $yesterday])->assertSessionHasErrors('valid_until');
        $this->post($url, [...$values, 'valid_until' => null])->assertSessionHasErrors('valid_until');
        $old = $this->assign($budget, $person, '2026-01-01');
        $this->post($url, $values)->assertSessionHasErrors('user_id');
        $this->assertTrue($this->canRead($person));

        $this->delete("{$url}/{$old->id}")->assertSessionHasNoErrors();
        $this->assertSame($yesterday, $old->refresh()->valid_until);
        $this->assertFalse($this->canRead($person));
        $this->delete("{$url}/{$old->id}")->assertNotFound();

        $this->post($url, $values)->assertSessionHasNoErrors();
        $new = BudgetApprover::query()->whereKeyNot($old->id)->sole();
        $this->delete("{$url}/{$new->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($new);
        $this->assertLogged('budget.approver_ended', ['user_id' => $person->id]);
        $this->assertSame(1825, SecurityRetention::days(SecurityRetention::category('budget.approver_ended')));
    }

    public function test_nur_finanzen_pflegen_und_nur_mit_frischer_bestaetigung(): void
    {
        $budget = $this->budget();
        $paths = ['/budgets/neu', '/budgets/einheiten', "/budgets/{$budget->id}"];
        $this->get('/budgets')->assertRedirect('/anmelden');
        foreach ([Role::Reader, Role::Editor, Role::Admin] as $role) {
            $this->signedIn($role);
            foreach (['/budgets', ...$paths] as $path) {
                $this->get($path)->assertForbidden();
            }
            $this->post('/budgets')->assertForbidden();
            $this->post('/budgets/einheiten')->assertForbidden();
            $this->put("/budgets/einheiten/{$budget->unit_id}")->assertForbidden();
            $this->put("/budgets/{$budget->id}")->assertForbidden();
            $this->post("/budgets/{$budget->id}/zustaendige")->assertForbidden();
            $this->delete("/budgets/{$budget->id}/zustaendige/{$budget->id}")->assertForbidden();
            $this->post('/abmelden');
        }
        $this->signedIn(Role::Finance);
        $this->travel(11)->minutes();
        $this->get('/budgets')->assertOk();
        foreach ($paths as $path) {
            $this->get($path)->assertRedirect('/bestaetigen');
        }
        $this->put("/budgets/{$budget->id}", $this->form($budget->unit_id))->assertRedirect('/bestaetigen');
        $this->assertSame(1, $budget->refresh()->lock_version);
    }

    public function test_schulen_sehen_nur_ihre_budgets(): void
    {
        $there = $this->otherOrganization();
        $foreign = $this->budget($there, 'Fremdes Budget');
        $stranger = $this->account(organization: $there);
        $budget = $this->budget();
        $this->signedIn(Role::Finance);

        $this->get('/budgets')->assertInertia(fn (Page $page) => $page->has('budgets', 1)->where('budgets.0.id', $budget->id));
        $this->get("/budgets/{$foreign->id}")->assertNotFound();
        $this->put("/budgets/{$foreign->id}", $this->form($budget->unit_id))->assertNotFound();
        $this->post("/budgets/{$foreign->id}/zustaendige", ['user_id' => $this->account()->id, 'level' => 'first', 'valid_from' => '2099-01-01', 'valid_until' => '2099-12-31'])->assertNotFound();
        $this->post("/budgets/{$budget->id}/zustaendige", ['user_id' => $stranger->id, 'level' => 'first', 'valid_from' => '2099-01-01', 'valid_until' => '2099-12-31'])->assertSessionHasErrors('user_id');
        $this->post('/budgets', $this->form($foreign->unit_id))->assertSessionHasErrors('unit_id');

        $this->expectExceptionMessage('budget_approvers_organization_id_user_id_foreign');
        $this->assign($budget, $stranger, '2026-01-01');
    }

    /** Recht neu bestimmen, wie bei einer neuen Anfrage. */
    private function canRead(User $user): bool
    {
        request()->attributes->remove("approver.{$user->id}");

        return $user->can('budget_orders.read');
    }

    private function budget(?Organization $organization = null, string $name = 'ICT-Geräte'): Budget
    {
        $owner = $organization === null ? [] : ['organization_id' => $organization->id];
        $unit = OrganizationUnit::query()->create(['unit_type' => 'school_house', 'name' => "Haus {$name}", ...$owner]);

        return Budget::query()->create(['unit_id' => $unit->id, 'name' => $name, 'valid_from' => '2026-01-01', 'valid_until' => '2026-12-31', 'amount_cents' => 1000000, ...$owner]);
    }

    private function assign(Budget $budget, User $user, string $from): BudgetApprover
    {
        return BudgetApprover::query()->create(['budget_id' => $budget->id, 'user_id' => $user->id, 'level' => 'first', 'valid_from' => $from, 'valid_until' => '2099-12-31']);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function form(string $unit, array $values = []): array
    {
        return ['unit_id' => $unit, 'name' => 'ICT-Geräte', 'account_code' => null, 'valid_from' => '2026-01-01', 'valid_until' => '2026-12-31', 'amount' => '10000', ...$values];
    }
}
