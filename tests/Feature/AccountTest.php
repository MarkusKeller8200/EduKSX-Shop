<?php

namespace Tests\Feature;

use EduKSX\Core\Auth\Passkeys;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Tests\Support\SoftPasskey;

/** Eigenes Konto: Ändern nur mit frischer Bestätigung (KONZEPT-ANMELDUNG §3 «Heikle Aktionen», PK4, PK7). */
final class AccountTest extends ShopTestCase
{
    public function test_heikle_aktionen_verlangen_nach_zehn_minuten_eine_bestaetigung(): void
    {
        $user = $this->account();
        $passkey = $this->withPasskey($user);
        $this->signIn($passkey)->assertOk();
        $this->postJson('/konto/codes')->assertOk();

        $this->travel(11)->minutes();
        $this->postJson('/konto/codes')->assertStatus(423);
        $this->postJson('/konto/passkeys/optionen')->assertStatus(423);
        $this->from('/konto')->put('/konto/passwort')->assertRedirect('/bestaetigen');

        $options = $this->postJson('/bestaetigen/optionen')->assertOk()->json();
        $this->postJson('/bestaetigen', ['credential' => $passkey->get($options)])->assertOk()->assertJson(['redirect' => url('/konto')]);
        $this->assertCount(8, $this->postJson('/konto/codes')->assertOk()->json('codes'));
        $this->assertLogged('mfa.step_up', ['method' => 'passkey']);
    }

    public function test_fremder_passkey_bestaetigt_nicht(): void
    {
        $other = $this->withPasskey($this->account());
        $this->signedIn();
        $options = $this->postJson('/bestaetigen/optionen')->json();
        $this->postJson('/bestaetigen', ['credential' => $other->get((array) $options)])->assertUnprocessable();
    }

    public function test_zweiter_passkey_und_schutz_des_letzten(): void
    {
        $user = $this->signedIn();
        [$first] = Passkeys::forOwner($user->id);
        $this->withHeader('X-Inertia', 'true')->from('/konto')->delete("/konto/passkeys/{$first['id']}")->assertSessionHasErrors('passkey');
        $this->flushHeaders();

        $options = $this->postJson('/konto/passkeys/optionen')->assertOk()->json();
        $this->postJson('/konto/passkeys', ['credential' => (new SoftPasskey)->create($options), 'label' => 'Zweites Gerät'])->assertOk();
        DB::table('sessions')->insert(['id' => 'verlorenes-geraet', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $this->delete("/konto/passkeys/{$first['id']}")->assertRedirect('/konto');
        $this->assertSame(0, DB::table('sessions')->where('id', 'verlorenes-geraet')->count());
        $this->assertAuthenticatedAs($user);
        $this->get('/konto')->assertInertia(fn (AssertableInertia $page) => $page->has('passkeys', 1)->where('passkeys.0.label', 'Zweites Gerät'));
    }

    public function test_passwort_aendern_beendet_andere_sitzungen(): void
    {
        $user = $this->signedIn();
        DB::table('sessions')->insert(['id' => 'andere', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $this->put('/konto/passwort', ['password' => 'ein neues langes Passwort', 'password_confirmation' => 'ein neues langes Passwort'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('ein neues langes Passwort', (string) $user->refresh()->password));
        $this->assertSame(0, DB::table('sessions')->where('id', 'andere')->count());
    }

    public function test_passkeys_gehen_mit_dem_konto(): void
    {
        $user = $this->account();
        $this->withPasskey($user);
        $user->delete();
        $this->assertSame(0, Passkeys::count($user->id));
    }

    public function test_historie_enthaelt_keine_geheimnisse(): void
    {
        $user = $this->account();
        $this->withPasskey($user);
        $changes = DB::table('data_changes')->get()->toJson();
        $this->assertStringNotContainsString((string) json_encode($user->refresh()->password), $changes);
        $this->assertStringNotContainsString(substr((string) $user->password, 7), $changes);
    }
}
