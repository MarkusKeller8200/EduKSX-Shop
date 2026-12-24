<?php

namespace Tests\Feature;

use App\Auth\AccountSetups;
use App\Enums\Role;
use App\Enums\SetupPurpose;
use App\Models\Organization;
use App\Models\User;
use App\Support\Organization as CurrentOrganization;
use EduKSX\Core\OrganizationContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\SoftPasskey;
use Tests\TestCase;

/** Grundlage der Tests mit eingerichteter Schule und erfundenen Konten. */
abstract class ShopTestCase extends TestCase
{
    use RefreshDatabase;

    protected const PASSWORD = 'vier erfundene Worte hier';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(0, Artisan::call('shop:einrichten'));
    }

    protected function tearDown(): void
    {
        OrganizationContext::set(null);
        parent::tearDown();
    }

    /** Zweite Schule in derselben Datenbank, nur für die Prüfung der Trennung. */
    protected function otherOrganization(): Organization
    {
        return Organization::query()->create(['name' => 'Schule Beispiel']);
    }

    protected function account(Role $role = Role::Reader, ?Organization $organization = null): User
    {
        return User::factory()->role($role)->create(['organization_id' => $organization->id ?? CurrentOrganization::instanceId()]);
    }

    /** Konto mit eingerichtetem Passkey über den echten Weg, ohne Anmeldung. */
    protected function withPasskey(User $user): SoftPasskey
    {
        $this->get(AccountSetups::issue($user, SetupPurpose::Activation)['link'])->assertRedirect('/einrichten');
        $this->post('/einrichten/passwort', ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])->assertSessionHasNoErrors();
        $passkey = new SoftPasskey;
        $this->setUpPasskey($passkey)->assertOk();

        return $passkey;
    }

    /** @return TestResponse<Response> */
    protected function setUpPasskey(SoftPasskey $passkey, string $label = 'Testgerät'): TestResponse
    {
        $options = $this->postJson('/einrichten/optionen')->assertOk()->json();

        return $this->postJson('/einrichten/passkey', ['credential' => $passkey->create($options), 'label' => $label]);
    }

    /** @return TestResponse<Response> */
    protected function signIn(SoftPasskey $passkey): TestResponse
    {
        $options = $this->postJson('/anmelden/optionen')->assertOk()->json();

        return $this->postJson('/anmelden', ['credential' => $passkey->get($options)]);
    }

    /** Neues Konto, angemeldet mit Passkey und damit frisch bestätigt. */
    protected function signedIn(Role $role = Role::Reader, ?Organization $organization = null): User
    {
        $user = $this->account($role, $organization);
        $this->signIn($this->withPasskey($user))->assertOk();
        $this->assertAuthenticatedAs($user);

        return $user;
    }

    /** @param  array<string, mixed>  $details */
    protected function assertLogged(string $action, array $details = []): void
    {
        $entries = DB::table('security_events')->where('action', $action)->pluck('details');
        $this->assertNotEmpty($entries, "Kein Eintrag «{$action}» im Sicherheitsprotokoll");
        if ($details !== []) {
            $this->assertTrue($entries->contains(fn (mixed $entry): bool => array_intersect_key((array) json_decode((string) $entry, true), $details) == $details), "Eintrag «{$action}» ohne ".json_encode($details));
        }
    }
}
