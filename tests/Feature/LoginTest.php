<?php

namespace Tests\Feature;

use App\Auth\AccountSetups;
use App\Enums\SetupPurpose;
use Tests\Support\SoftPasskey;

/** Anmeldung nur mit Passkey (KONZEPT-ANMELDUNG PK1, PK6, PP2) und Sitzungsdauer (AN5). */
final class LoginTest extends ShopTestCase
{
    public function test_anmelden_und_abmelden_mit_passkey(): void
    {
        $user = $this->account();
        $passkey = $this->withPasskey($user);
        $this->get('/konto')->assertRedirect('/anmelden');
        $this->signIn($passkey)->assertOk()->assertJson(['redirect' => url('/konto')]);
        $this->assertAuthenticatedAs($user);
        $this->assertSame(now()->toDateString(), substr((string) $user->refresh()->last_login_on, 0, 10));
        $this->assertLogged('login.succeeded', ['method' => 'passkey']);

        $this->post('/abmelden')->assertRedirect('/anmelden');
        $this->assertGuest();
        $this->assertLogged('session.logout');
    }

    public function test_optionen_verraten_weder_konto_noch_passkeys(): void
    {
        $this->withPasskey($this->account());
        $options = $this->postJson('/anmelden/optionen')->assertOk()->json();
        $this->assertSame([], $options['allowCredentials'] ?? []);
        $this->assertSame('required', $options['userVerification']);
    }

    public function test_antwort_gilt_nur_einmal(): void
    {
        $passkey = $this->withPasskey($this->account());
        $answer = $passkey->get((array) $this->postJson('/anmelden/optionen')->json());
        $this->postJson('/anmelden', ['credential' => $answer])->assertOk();
        $this->post('/abmelden');
        $this->postJson('/anmelden', ['credential' => $answer])->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_unbekannter_passkey_fremde_herkunft_und_fehlende_pruefung_am_geraet(): void
    {
        $this->signIn(new SoftPasskey)->assertUnprocessable();
        $passkey = $this->withPasskey($this->account());
        $passkey->isVerifying = false;
        $this->signIn($passkey)->assertUnprocessable();

        $user = $this->account();
        $this->get(AccountSetups::issue($user, SetupPurpose::Activation)['link']);
        $this->post('/einrichten/passwort', ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD]);
        $this->setUpPasskey(new SoftPasskey('https://boese.example'))->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_gesperrtes_konto_meldet_sich_nicht_an_und_verliert_die_sitzung(): void
    {
        $user = $this->account();
        $passkey = $this->withPasskey($user);
        $this->signIn($passkey)->assertOk();
        $user->refresh()->update(['disabled_at' => now()]);
        $this->app['auth']->forgetGuards();
        $this->get('/konto')->assertRedirect('/anmelden');
        $this->signIn($passkey)->assertUnprocessable()->assertJson(['message' => 'Das hat mit dem Passkey nicht geklappt. Bitte nochmals versuchen.']);
        $this->assertLogged('login.failed', ['reason' => 'inactive']);
    }

    public function test_sitzung_endet_nach_acht_stunden_leerlauf(): void
    {
        $this->signedIn();
        $this->get('/konto')->assertOk();
        $this->travel(481)->minutes();
        $this->get('/konto')->assertRedirect('/anmelden');
        $this->assertGuest();
    }
}
