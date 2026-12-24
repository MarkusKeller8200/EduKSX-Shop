<?php

namespace Tests\Feature;

use App\Auth\AccountSetups;
use App\Enums\Role;
use App\Enums\SetupPurpose;
use App\Models\AccountSetup;
use App\Models\User;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Auth\RecoveryCodes;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia;
use Tests\Support\SoftPasskey;

/** Einrichten und Wiederherstellen des Zugangs (KONZEPT-ANMELDUNG RG4, PP3, PP6, PP11). */
final class SetupTest extends ShopTestCase
{
    public function test_befehl_legt_die_erste_administration_an_und_gibt_den_link_aus(): void
    {
        $this->assertSame(0, Artisan::call('shop:konto-anlegen', ['email' => 'Admin@Schule.example', 'name' => 'Adele Muster', '--rolle' => 'admin']));
        $this->assertStringContainsString('/einrichten/', Artisan::output());

        $user = User::query()->sole();
        $this->assertSame(['admin@schule.example', Role::Admin, null], [$user->email, $user->role, $user->password]);
        $this->assertSame(SetupPurpose::Activation, AccountSetup::query()->sole()->purpose);
        $this->assertLogged('account.created', ['user_id' => $user->id]);
    }

    public function test_befehl_weist_ungueltige_angaben_und_bestehende_konten_ab(): void
    {
        $this->assertSame(1, Artisan::call('shop:konto-anlegen', ['email' => 'kein', 'name' => 'Lea', '--rolle' => 'chef']));
        $user = $this->account();
        $this->withPasskey($user);
        $this->assertSame(1, Artisan::call('shop:konto-anlegen', ['email' => $user->email, 'name' => 'Lea']));
        $this->assertSame(1, User::query()->count());
    }

    public function test_konto_mit_passwort_erhaelt_keinen_link_ohne_zweiten_nachweis(): void
    {
        $user = $this->account();
        $this->withPasskey($user);
        $this->assertSame(0, Artisan::call('shop:zugang-wiederherstellen', ['email' => $user->email, '--zuruecksetzen' => true]));
        $this->assertSame(0, Passkeys::count($user->id));
        $this->assertSame(1, Artisan::call('shop:konto-anlegen', ['email' => $user->email, 'name' => $user->name]));
        $this->assertSame(SetupPurpose::Reset, AccountSetup::query()->sole()->purpose);
    }

    public function test_sperren_zieht_den_offenen_link_zurueck(): void
    {
        $user = $this->account();
        $link = AccountSetups::issue($user, SetupPurpose::Activation)['link'];
        $this->signedIn(Role::Admin);
        $this->post("/admin/benutzer/{$user->id}/sperren");
        $this->post("/admin/benutzer/{$user->id}/freigeben");
        $this->post('/abmelden');
        $this->assertTrue($user->refresh()->isActive());
        $this->get($link)->assertForbidden();
    }

    public function test_neues_konto_setzt_passwort_und_passkey_und_erhaelt_acht_codes(): void
    {
        $user = User::factory()->create(['password' => null]);
        $this->get(AccountSetups::issue($user, SetupPurpose::Activation)['link'])->assertRedirect('/einrichten');
        $this->get('/einrichten')->assertInertia(fn (AssertableInertia $page) => $page->component('auth/einrichten')->where('step', 'password'));
        $this->postJson('/einrichten/optionen')->assertForbidden();
        $this->post('/einrichten/passwort', ['password' => 'zu kurz', 'password_confirmation' => 'zu kurz'])->assertSessionHasErrors('password');
        $this->post('/einrichten/passwort', ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])->assertRedirect('/einrichten');

        $codes = $this->setUpPasskey(new SoftPasskey)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json('codes');

        $this->assertCount(8, $codes);
        $this->assertNotNull(RecoveryCodes::use($codes[0], $user->refresh()->recovery_codes ?? []));
        $this->assertSame(1, Passkeys::count($user->id));
        $this->assertGuest();
        $this->assertSame(0, AccountSetup::query()->count());
        $this->get('/einrichten')->assertForbidden();
        $this->assertLogged('passkey.added');
    }

    public function test_unterbrochene_aktivierung_verlangt_das_gesetzte_passwort(): void
    {
        $user = User::factory()->create(['password' => null]);
        $link = AccountSetups::issue($user, SetupPurpose::Activation)['link'];
        $this->get($link);
        // Während dieser Sitzung setzt eine zweite mit demselben Link das Passwort
        $user->update(['password' => self::PASSWORD]);
        $this->post('/einrichten/passwort', ['password' => 'Fremdes-Passwort-2026', 'password_confirmation' => 'Fremdes-Passwort-2026'])->assertForbidden();
        $this->postJson('/einrichten/optionen')->assertForbidden();

        $this->get($link);
        $this->get('/einrichten')->assertInertia(fn (AssertableInertia $page) => $page->where('step', 'proof'));
        $this->post('/einrichten/nachweis', ['proof' => self::PASSWORD])->assertRedirect('/einrichten');
        $this->get('/einrichten')->assertInertia(fn (AssertableInertia $page) => $page->where('step', 'passkey'));
        $this->setUpPasskey(new SoftPasskey)->assertOk();
    }

    public function test_link_gilt_einmal_befristet_und_nur_der_neueste(): void
    {
        $user = $this->account();
        $old = AccountSetups::issue($user, SetupPurpose::Activation)['link'];
        $new = AccountSetups::issue($user, SetupPurpose::Activation)['link'];
        $this->get($old)->assertForbidden();
        $this->get($new)->assertRedirect('/einrichten');
        $this->travel(73)->hours();
        $this->get('/einrichten')->assertForbidden();
        $this->get($new)->assertForbidden();
        $this->assertSame(1, AccountSetups::prune());
    }

    public function test_link_eines_gesperrten_kontos_ist_ungueltig(): void
    {
        $user = $this->account();
        $link = AccountSetups::issue($user, SetupPurpose::Activation)['link'];
        $user->update(['disabled_at' => now()]);
        $this->get($link)->assertForbidden();
    }

    public function test_gespeichert_sind_nur_hashes(): void
    {
        ['link' => $link, 'code' => $code] = AccountSetups::issue($this->account(), SetupPurpose::Reset);
        $row = json_encode(AccountSetup::query()->toBase()->first(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString(basename($link), $row);
        $this->assertStringNotContainsString((string) $code, $row);
    }

    public function test_zuruecksetzen_entfernt_passkeys_und_codes_und_verlangt_link_und_passwort(): void
    {
        $user = $this->account();
        $old = $this->withPasskey($user);
        $this->assertSame(0, Artisan::call('shop:zugang-wiederherstellen', ['email' => $user->email, '--zuruecksetzen' => true]));
        $this->assertSame(0, Passkeys::count($user->id));
        $this->assertNull($user->refresh()->recovery_codes);
        $this->signIn($old)->assertUnprocessable();

        $this->get(AccountSetups::issue($user, SetupPurpose::Reset)['link']);
        $this->get('/einrichten')->assertInertia(fn (AssertableInertia $page) => $page->where('step', 'proof'));
        $this->postJson('/einrichten/optionen')->assertForbidden();
        // über diesen Weg lässt sich das Passwort nicht ersetzen
        $this->post('/einrichten/passwort', ['password' => 'ganz anderes Passwort', 'password_confirmation' => 'ganz anderes Passwort'])->assertForbidden();
        $this->post('/einrichten/nachweis', ['proof' => 'falsch'])->assertSessionHasErrors('proof');
        $this->post('/einrichten/nachweis', ['proof' => self::PASSWORD])->assertSessionHasNoErrors();

        $new = new SoftPasskey;
        $this->setUpPasskey($new)->assertOk();
        $this->signIn($new)->assertOk();
        $this->assertLogged('mfa.reset');
    }

    public function test_zuruecksetzen_nimmt_auch_den_uebergebenen_code(): void
    {
        $user = $this->account();
        ['link' => $link, 'code' => $code] = AccountSetups::issue($user, SetupPurpose::Reset);
        $this->get($link);
        $this->post('/einrichten/nachweis', ['proof' => $code])->assertSessionHasNoErrors();
        $this->setUpPasskey(new SoftPasskey)->assertOk();
    }

    public function test_wiederherstellungscode_gilt_einmal_und_nur_mit_link(): void
    {
        $user = $this->account();
        $codes = AccountSetups::renewCodes($user);
        $this->get(AccountSetups::issue($user, SetupPurpose::Recovery)['link']);
        $this->post('/einrichten/nachweis', ['proof' => 'nur-fuer-tests-passwort'])->assertSessionHasErrors('proof');
        $this->post('/einrichten/nachweis', ['proof' => $codes[3]])->assertSessionHasNoErrors();
        $this->assertCount(7, $user->refresh()->recovery_codes ?? []);
        $this->setUpPasskey(new SoftPasskey)->assertOk();
        $this->assertNull(RecoveryCodes::use($codes[0], $user->refresh()->recovery_codes ?? []), 'alte Codes sind ungültig');
        $this->assertLogged('mfa.recovery_used');
    }

    public function test_wiederherstellen_ohne_codes_verweist_auf_das_zuruecksetzen(): void
    {
        $this->assertSame(1, Artisan::call('shop:zugang-wiederherstellen', ['email' => $this->account()->email]));
        $this->assertSame(1, Artisan::call('shop:zugang-wiederherstellen', ['email' => 'niemand@schule.example']));
    }

    public function test_versuche_mit_dem_nachweis_sind_begrenzt(): void
    {
        $user = $this->account();
        $this->get(AccountSetups::issue($user, SetupPurpose::Reset)['link']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/einrichten/nachweis', ['proof' => 'falsch'])->assertSessionHasErrors('proof');
        }
        $this->post('/einrichten/nachweis', ['proof' => 'nur-fuer-tests-passwort'])->assertTooManyRequests();
        $this->assertLogged('login.locked');
    }
}
