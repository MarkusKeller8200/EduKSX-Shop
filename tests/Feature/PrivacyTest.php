<?php

namespace Tests\Feature;

use App\Auth\AccountSetups;
use App\Data\PersonalExport;
use App\Data\ProcessingDirectory;
use App\Enums\Role;
use App\Enums\SetupPurpose;
use App\Models\Budget;
use App\Models\BudgetApprover;
use App\Models\IdempotencyKey;
use App\Models\Order;
use App\Models\OrganizationUnit;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Support\ExpiredRows;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Data\DataClasses;
use EduKSX\Core\Data\Purposes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Zweck je Tabelle, Verzeichnis und Auskunft (DB-Standard B8, B9, AS3, AS4; KONZEPT-ANMELDUNG PK4). */
final class PrivacyTest extends ShopTestCase
{
    public function test_jede_tabelle_hat_genau_einen_zweck(): void
    {
        $this->assertSame(['missing' => [], 'duplicate' => []], Purposes::problems($this->tables()));
        $this->assertSame([], array_values(array_diff(array_merge(...array_column(Purposes::map(), 'tables')), $this->tables())), 'Zweck für eine Tabelle, die es nicht gibt');
    }

    public function test_verzeichnis_entspricht_dem_code(): void
    {
        $document = (string) file_get_contents(base_path(ProcessingDirectory::PATH));
        $this->assertSame(ProcessingDirectory::render($document), $document, 'Veraltet: php artisan shop:datenschutz-verzeichnis');
    }

    public function test_auskunft_kennt_jede_tabelle(): void
    {
        $known = [...array_keys(PersonalExport::COLUMNS), ...array_keys(PersonalExport::NOT_PERSONAL), ...array_diff(DataClasses::FRAMEWORK, ['sessions'])];
        $this->assertSame([], array_values(array_diff($this->tables(), $known)), 'Tabelle fehlt in App\Data\PersonalExport');
        foreach (PersonalExport::COLUMNS as $table => $columns) {
            $this->assertSame([], array_values(array_diff($columns, Schema::getColumnListing($table))), $table);
        }
    }

    public function test_meine_daten_enthalten_alles_ueber_mich_und_nichts_ueber_andere(): void
    {
        $other = $this->account(Role::Admin);
        $other->update(['name' => 'Fremde Person', 'email' => 'fremd@schule.example']);
        $this->fillEveryTable($other, 'Fremdes Gerät', '192.0.2.99');

        $user = $this->signedIn();
        $this->fillEveryTable($user, 'Mein Telefon', '192.0.2.7', withPasskey: false);
        LocalLogin::log('account.locked', $user->organization_id, new Actor('user', $other->id), ['user_id' => $user->id]);
        LocalLogin::log('account.locked', $user->organization_id, new Actor('user', $user->id), ['user_id' => $other->id]);

        $response = $this->postJson('/konto/daten')->assertOk();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $data = (array) $response->json('data');
        $this->assertSame(array_keys(PersonalExport::COLUMNS), array_keys($data));
        foreach ($data as $table => $part) {
            $this->assertNotEmpty($part['rows'], "Keine Zeilen aus {$table}");
            $this->assertSame(array_keys($part['fields']), array_keys($part['rows'][0]), "Beschriftung zu {$table}");
        }
        $this->assertSame(PersonalExport::NOTICE, $response->json('notice'));
        $this->assertTrue($response->json('complete'));
        $this->assertSame($user->email, $data['users']['rows'][0]['email']);
        $this->assertSame(['ICT-Geräte', 'first'], [$data['budget_approvers']['rows'][0]['budget_id'], $data['budget_approvers']['rows'][0]['level']]);
        $this->assertSame(['Grund Mein Telefon', 'Entwurf Mein Telefon'], array_column($data['orders']['rows'], 'reason'));
        // die Anmeldung steht ohne Organisation im Protokoll
        $actions = array_column($data['security_events']['rows'], 'person_role', 'action');
        $this->assertSame('actor', $actions['login.succeeded']);
        $this->assertSame('actor', $actions['export.personal_data']);
        $this->assertContains(['action' => 'account.locked', 'person_role' => 'target'], array_map(fn (array $row): array => array_intersect_key($row, ['action' => 1, 'person_role' => 1]), $data['security_events']['rows']));

        $content = (string) $response->getContent();
        foreach ([$other->id, 'Fremde Person', 'fremd@schule.example', 'Fremdes Gerät', '192.0.2.99', 'fremde.einstellung'] as $foreign) {
            $this->assertStringNotContainsString($foreign, $content);
        }
        $this->assertNoSecrets($user, $content);
        $this->assertLogged('export.personal_data', ['user_id' => $user->id]);
    }

    /** #36: derselbe Inhalt wie in der Oberfläche, mit denselben Hürden. */
    public function test_auskunft_ueber_die_api(): void
    {
        $path = '/api/v1/me/data-export';
        $this->getJson($path)->assertUnauthorized();
        $user = $this->signedIn();
        $this->fillEveryTable($user, 'Mein Telefon', '192.0.2.7', withPasskey: false);
        $this->freezeTime();
        $page = $this->postJson('/konto/daten')->assertOk()->json();
        DB::table('security_events')->where('action', 'export.personal_data')->delete();
        $response = $this->getJson($path)->assertOk();
        $this->assertSame($page, $response->json());
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertNoSecrets($user, (string) $response->getContent());
        $this->assertLogged('export.personal_data', ['user_id' => $user->id]);
        $schemas = json_decode((string) file_get_contents(base_path('openapi/shop-v1.json')), true, flags: JSON_THROW_ON_ERROR)['components']['schemas'];
        $this->assertSame(array_keys($schemas['DataExport']['properties']), array_keys((array) $response->json()));
        $this->assertSame(array_keys($schemas['DataExportTable']['properties']), array_keys((array) $response->json('data.users')));

        $this->getJson("{$path}?user_id={$user->id}")->assertUnprocessable();
        foreach (['cross-site', 'same-site'] as $site) {
            $this->getJson($path, ['Sec-Fetch-Site' => $site])->assertForbidden();
        }
        $this->travel(11)->minutes();
        $this->getJson($path)->assertStatus(423)->assertHeader('Content-Type', 'application/problem+json')->assertJsonPath('code', 'step_up_required')
            ->assertJsonPath('detail', 'Bitte zuerst mit dem Passkey bestätigen und danach wiederholen.');
        $this->get($path)->assertStatus(423);
        $this->assertSame(1, DB::table('security_events')->where('action', 'export.personal_data')->count());
        for ($i = 0; $i < 3; $i++) {
            $this->getJson($path)->assertStatus(423);
        }
        $this->getJson($path)->assertTooManyRequests();
    }

    public function test_auskunft_der_administration_zeigt_kein_verhalten(): void
    {
        $user = $this->account();
        $this->signIn($this->withPasskey($user))->assertOk();
        $user->refresh()->forceFill(['last_login_on' => '2026-01-02'])->saveQuietly();
        $this->fillEveryTable($user, 'Privates Telefon', '192.0.2.7', withPasskey: false);
        DB::table('auth_passkeys')->where('account_id', $user->id)->update(['label' => 'Privates Telefon']);
        $this->post('/abmelden');

        $admin = $this->signedIn(Role::Admin);
        $this->post("/admin/benutzer/{$user->id}/sperren");
        AccountSetups::issue($user->refresh(), SetupPurpose::Recovery);
        $response = $this->postJson("/admin/benutzer/{$user->id}/daten")->assertOk();
        $this->assertSame([PersonalExport::REVIEW, PersonalExport::NOTICE], [$response->json('review'), $response->json('notice')]);
        $this->assertSame(['users', 'budget_approvers', 'orders', 'order_items', 'order_decisions', 'purchase_orders', 'goods_receipts', 'account_setups', 'data_changes', 'security_events'], array_keys((array) $response->json('data')));
        $this->assertSame(['target'], array_values(array_unique(array_column((array) $response->json('data.security_events.rows'), 'person_role'))));
        $this->assertContains('account.locked', array_column((array) $response->json('data.security_events.rows'), 'action'));
        $this->assertEqualsCanonicalizing(['users', 'orders', 'order_items', 'order_decisions', 'idempotency_keys', 'auth_passkeys', 'sessions', 'security_holds', 'security_hold_requests', 'settings', 'data_changes', 'security_events'], array_keys((array) $response->json('withheld')));

        $content = (string) $response->getContent();
        // Einrichten geschieht ohne Anmeldung und steht darum ohne Person in der Historie
        $changes = array_column((array) $response->json('data.data_changes.rows'), 'changes');
        $this->assertSame([['name', 'role', 'email'], ['disabled_at']], array_map(fn (array $change): array => array_values(array_intersect(['name', 'role', 'email', 'disabled_at', 'password', 'recovery_codes'], array_keys($change))), $changes));
        $this->assertSame(['returned'], array_column((array) $response->json('data.orders.rows'), 'status'), 'ohne den Warenkorb');
        foreach ([$admin->id, 'Privates Telefon', '192.0.2.7', 'Wunsch Lupe', '2026-01-02', 'login.succeeded', 'password.reset', 'passkey.added', 'mfa.'] as $behaviour) {
            $this->assertStringNotContainsString($behaviour, $content);
        }
        $this->assertNoSecrets($user, $content);
        $this->assertLogged('export.personal_data', ['user_id' => $user->id]);
    }

    public function test_auskunft_nennt_nicht_wer_gehandelt_hat(): void
    {
        $user = $this->account();
        $passkey = $this->withPasskey($user);
        $admin = $this->signedIn(Role::Admin);
        $this->post("/admin/benutzer/{$user->id}/sperren");
        $this->post("/admin/benutzer/{$user->id}/freigeben");
        $this->post('/abmelden');

        $this->signIn($passkey)->assertOk();
        $response = $this->postJson('/konto/daten')->assertOk();
        $this->assertStringNotContainsString($admin->id, (string) $response->getContent());
        $changes = array_merge(...array_map(array_keys(...), array_column((array) $response->json('data.data_changes.rows'), 'changes')));
        $this->assertSame([], array_diff(['disabled_at', 'password', 'recovery_codes'], $changes));
    }

    public function test_auskunft_verlangt_recht_organisation_und_bestaetigung(): void
    {
        $target = $this->account();
        $there = $this->account(organization: $this->otherOrganization());
        $this->postJson('/konto/daten')->assertUnauthorized();
        foreach ([Role::Reader, Role::Editor] as $role) {
            $this->signedIn($role);
            $this->postJson("/admin/benutzer/{$target->id}/daten")->assertForbidden();
            $this->post('/abmelden');
        }
        $this->signedIn(Role::Admin);
        $this->postJson("/admin/benutzer/{$there->id}/daten")->assertNotFound();
        $this->travel(11)->minutes();
        $this->postJson("/admin/benutzer/{$target->id}/daten")->assertStatus(423);
        $this->postJson('/konto/daten')->assertStatus(423);
        $this->assertSame(0, DB::table('security_events')->where('action', 'export.personal_data')->count());
    }

    public function test_abgelaufene_sitzungen_und_zaehler_werden_geloescht(): void
    {
        $limit = time() - (int) config('session.lifetime') * 60;
        foreach (['alt' => $limit - 10, 'neu' => $limit + 60] as $id => $time) {
            DB::table('sessions')->insert(['id' => $id, 'ip_address' => '192.0.2.7', 'payload' => '', 'last_activity' => $time]);
            DB::table('cache')->insert(['key' => $id, 'value' => '1', 'expiration' => $id === 'alt' ? time() - 1 : time() + 60]);
        }
        $this->assertSame(2, ExpiredRows::delete());
        $this->assertSame(['neu', 'neu'], [DB::table('sessions')->value('id'), DB::table('cache')->value('key')]);
    }

    /** Je Tabelle mindestens eine Zeile zum Konto; alle Angaben erfunden. */
    private function fillEveryTable(User $user, string $label, string $ip, bool $withPasskey = true): void
    {
        if ($withPasskey) {
            $this->withPasskey($user);
            DB::table('auth_passkeys')->where('account_id', $user->id)->update(['label' => $label]);
            $this->flushSession();
        }
        AccountSetups::issue($user, SetupPurpose::Recovery);
        $unit = OrganizationUnit::query()->create(['unit_type' => 'department', 'name' => "Fachschaft {$user->name}"]);
        $budget = Budget::query()->create(['unit_id' => $unit->id, 'name' => 'ICT-Geräte', 'valid_from' => '2026-01-01', 'valid_until' => '2026-12-31', 'amount_cents' => 100]);
        BudgetApprover::query()->create(['budget_id' => $budget->id, 'user_id' => $user->id, 'level' => 'first', 'valid_from' => '2026-01-01', 'valid_until' => '2026-12-31']);
        $order = Order::query()->create(['requested_by_id' => $user->id, 'number' => "2026-{$user->name}", 'budget_id' => $budget->id, 'delivery_unit_id' => $unit->id, 'reason' => "Grund {$label}", 'status' => 'returned', 'submitted_at' => now()]);
        $order->items()->create(['name' => 'Freier Wunsch Lupe', 'quantity' => 1, 'unit_price_cents' => 100, 'is_free_request' => true]);
        $order->decisions()->create(['level' => 'completing', 'decision' => 'returned', 'reason' => "Rückfrage {$label}", 'amount_cents' => 100]);
        $purchase = PurchaseOrder::query()->create(['supplier_id' => Supplier::query()->create(['name' => "Lieferant {$user->name}"])->id, 'number' => "EK-{$user->name}", 'ordered_on' => '2026-02-01', 'ordered_by_id' => $user->id]);
        $line = $purchase->items()->create(['order_item_id' => $order->items()->firstOrFail()->id, 'quantity' => 1, 'unit_price_cents' => 100]);
        $line->receipts()->create(['quantity' => 1, 'received_on' => '2026-02-02', 'received_by_id' => $user->id]);
        $purchase->invoices()->create(['budget_id' => $budget->id, 'invoice_number' => 'R-1', 'invoiced_on' => '2026-02-03', 'amount_cents' => 100]);
        IdempotencyKey::query()->create(['user_id' => $user->id, 'operation' => 'POST /api/v1/me/orders', 'key' => (string) str()->uuid(), 'fingerprint' => hash('sha256', $label), 'order_id' => $order->id, 'response' => ['data' => ['reason' => "Antwort {$label}"]]]);
        Order::query()->create(['requested_by_id' => $user->id, 'reason' => "Entwurf {$label}"]);
        DB::table('sessions')->insert(['id' => 'sitzung-'.$user->id, 'user_id' => $user->id, 'ip_address' => $ip, 'user_agent' => 'Testbrowser', 'payload' => 'geheimer-inhalt', 'last_activity' => time()]);
        DB::table('security_holds')->insert(['id' => (string) str()->uuid7(), 'organization_id' => $user->organization_id, 'kind' => 'incident', 'case_ref' => 'V-1', 'responsible_id' => $user->id, 'review_on' => '2027-01-01', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('security_hold_requests')->insert(['id' => (string) str()->uuid7(), 'organization_id' => $user->organization_id, 'step' => 'place', 'state' => 'open', 'requested_by_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('settings')->insert(['key' => $user->name === 'Fremde Person' ? 'fremde.einstellung' : 'eigene.einstellung', 'value' => '"x"', 'updated_by_id' => $user->id, 'updated_at' => now()]);
    }

    private function assertNoSecrets(User $user, string $content): void
    {
        $user->refresh();
        $passkey = DB::table('auth_passkeys')->where('account_id', $user->id)->first();
        $this->assertNotNull($passkey);
        foreach ([$user->password, ...$user->recovery_codes ?? [], DB::table('account_setups')->where('user_id', $user->id)->value('token_hash'), $passkey->credential_id, $passkey->user_handle, $passkey->public_key, 'geheimer-inhalt', 'sitzung-'] as $secret) {
            $this->assertNotEmpty($secret);
            $this->assertStringNotContainsString(trim((string) json_encode($secret), '"'), $content);
            $this->assertStringNotContainsString((string) $secret, $content);
        }
    }

    /** @return list<string> */
    private function tables(): array
    {
        return array_map(fn (array $table): string => $table['name'], Schema::getTables(schema: 'public'));
    }
}
