<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AccountSetup;
use App\Models\User;
use EduKSX\Core\OrganizationContext;
use Inertia\Testing\AssertableInertia;

/** Rechte und Trennung der Organisationen (DB-Standard B1): Ein Konto der einen Schule sieht nichts von der anderen. */
final class OrganizationTest extends ShopTestCase
{
    public function test_liste_zeigt_nur_konten_der_eigenen_organisation(): void
    {
        $here = $this->account();
        $other = $this->otherOrganization();
        $there = $this->account(organization: $other);

        $admin = $this->signedIn(Role::Admin);
        $this->assertListed([$admin, $here]);
        $this->post('/abmelden');

        $otherAdmin = $this->signedIn(Role::Admin, $other);
        $this->assertListed([$otherAdmin, $there]);
    }

    public function test_konto_einer_anderen_organisation_gibt_es_nicht(): void
    {
        $there = $this->account(organization: $this->otherOrganization());
        $this->signedIn(Role::Admin);
        $this->post("/admin/benutzer/{$there->id}/sperren")->assertNotFound();
        $this->post("/admin/benutzer/{$there->id}/freigeben")->assertNotFound();
        $this->assertTrue(User::query()->withoutGlobalScope('organization')->findOrFail($there->id)->isActive());
    }

    public function test_jedes_modell_mit_organisation_ist_gefiltert_und_erhaelt_sie_beim_anlegen(): void
    {
        $other = $this->otherOrganization();
        $this->account(organization: $other);
        $this->assertSame(0, User::query()->count());
        OrganizationContext::set($other->id);
        $this->assertSame(1, User::query()->count());
        $this->assertSame($other->id, User::query()->create(['name' => 'Nora Beispiel', 'email' => 'nora@schule.example', 'role' => Role::Reader])->organization_id);
        $this->assertTrue((new AccountSetup)->hasGlobalScope('organization'));
    }

    public function test_nur_die_administration_verwaltet_konten(): void
    {
        $target = $this->account();
        foreach ([Role::Reader, Role::Editor] as $role) {
            $this->signedIn($role);
            $this->get('/admin/benutzer')->assertForbidden();
            $this->post("/admin/benutzer/{$target->id}/sperren")->assertForbidden();
            $this->get('/konto')->assertOk();
            $this->post('/abmelden');
        }
        $this->get('/admin/benutzer')->assertRedirect('/anmelden');
    }

    public function test_sperren_und_freigeben_mit_frischer_bestaetigung(): void
    {
        $target = $this->account();
        $admin = $this->signedIn(Role::Admin);
        $this->post("/admin/benutzer/{$target->id}/sperren")->assertRedirect('/admin/benutzer');
        $this->assertFalse($target->refresh()->isActive());
        $this->assertLogged('account.locked', ['user_id' => $target->id]);
        $this->post("/admin/benutzer/{$target->id}/freigeben");
        $this->assertTrue($target->refresh()->isActive());

        $this->post("/admin/benutzer/{$admin->id}/sperren")->assertForbidden();
        $this->travel(11)->minutes();
        $this->from('/admin/benutzer')->post("/admin/benutzer/{$target->id}/sperren")->assertRedirect('/bestaetigen');
        $this->assertTrue($target->refresh()->isActive());
    }

    /** @param  list<User>  $users */
    private function assertListed(array $users): void
    {
        $this->get('/admin/benutzer')->assertInertia(function (AssertableInertia $page) use ($users): void {
            $page->component('admin/benutzer');
            $this->assertEqualsCanonicalizing(array_map(fn (User $user): string => $user->id, $users), array_column($page->toArray()['props']['users'], 'id'));
        });
    }
}
