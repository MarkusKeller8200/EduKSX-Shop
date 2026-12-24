<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;

/** Pflichtseiten, Fusszeile und Administration (KONZEPT-MODULVORLAGE MV1, MV2, MV8). */
final class PagesTest extends ShopTestCase
{
    /** @return array<string, array{0: string, 1: string}> */
    public static function infoPages(): array
    {
        $pages = ['hilfe', 'datenschutz', 'rechtliches', 'impressum', 'ki', 'versionen', 'entwickler', 'sitemap'];

        return array_combine($pages, array_map(fn (string $page): array => ["/{$page}", "info/{$page}"], $pages));
    }

    #[DataProvider('infoPages')]
    public function test_pflichtseite_ist_ohne_anmeldung_lesbar(string $path, string $component): void
    {
        $this->get($path)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component($component)->where('user', null)->has('footer.version'));
    }

    public function test_api_beschreibung_wird_selbst_ausgeliefert(): void
    {
        $this->get('/api/docs')->assertOk()->assertSee('api-reference')->assertDontSee('cdn.');
    }

    public function test_fusszeile_verlinkt_alle_pflichtseiten(): void
    {
        config(['shop.footer.build' => str_repeat('a1', 20), 'shop.footer.sponsor' => '', 'shop.footer.pages' => 'http://unsicher.example']);
        $footer = $this->footer();
        $this->assertSame(['/versionen', '/hilfe', '/datenschutz', '/rechtliches'], [$footer['versionHref'], $footer['helpHref'], $footer['privacyHref'], $footer['legalHref']]);
        $this->assertStringEndsWith('/tree/'.str_repeat('a1', 20), $footer['sourceUrl']);
        // leere oder unsichere Adressen blenden den Link aus
        $this->assertSame(['/impressum', '/ki', '/entwickler', '/api/docs', '/rechtliches#daten', '/sitemap'], array_column($footer['links'], 'href'));
    }

    public function test_quellcode_zeigt_auf_die_laufende_version(): void
    {
        config(['shop.footer.build' => null, 'shop.version.stage' => 'dev']);
        $this->assertStringEndsWith('/tree/main', $this->footer()['sourceUrl']);
        config(['shop.version.stage' => 'stabil']);
        $footer = $this->footer();
        $this->assertStringEndsWith('/tree/v'.trim((string) file_get_contents(base_path('VERSION'))), $footer['sourceUrl']);
    }

    public function test_administration_verlangt_das_recht(): void
    {
        foreach (['/admin', '/admin/benutzer', '/admin/system'] as $path) {
            $this->get($path)->assertRedirect('/anmelden');
        }
        $this->signedIn(Role::Editor);
        foreach (['/admin', '/admin/benutzer', '/admin/system'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->put('/admin/system/impressum', ['operator' => 'x', 'address' => '', 'contact' => '', 'privacy_contact' => ''])->assertForbidden();
    }

    public function test_uebersicht_zeigt_nur_zahlen_der_eigenen_schule(): void
    {
        $this->account()->update(['name' => 'Lea Beispiel']);
        $this->account()->update(['disabled_at' => now()]);
        $this->account(organization: $this->otherOrganization());
        $this->signedIn(Role::Admin);

        $this->get('/admin')->assertOk()->assertDontSee('Lea Beispiel')->assertInertia(fn (AssertableInertia $page) => $page->component('admin/uebersicht')
            ->where('counts', ['active' => 2, 'locked' => 1, 'without_passkey' => 1])->where('hasImprint', false));
    }

    public function test_impressum_wird_in_der_administration_gepflegt(): void
    {
        $user = $this->signedIn(Role::Admin);
        $imprint = ['operator' => 'Musterschule', 'address' => "Beispielweg 1\n8000 Zürich", 'contact' => 'sekretariat@schule.example', 'privacy_contact' => ''];
        $this->from('/admin/system')->put('/admin/system/impressum', [...$imprint, 'operator' => str_repeat('x', 301)])->assertSessionHasErrors('operator');
        $this->put('/admin/system/impressum', $imprint)->assertRedirect('/admin/system');

        $this->get('/impressum')->assertInertia(fn (AssertableInertia $page) => $page->where('imprint', $imprint));
        $this->assertSame($user->id, DB::table('settings')->where('key', 'imprint.operator')->value('updated_by_id'));
    }

    public function test_seiten_mit_anmeldung_werden_nie_zwischengespeichert(): void
    {
        $this->signedIn();
        $this->assertStringContainsString('no-store', (string) $this->get('/hilfe')->headers->get('Cache-Control'));
    }

    /** @return array{versionHref: string, helpHref: string, privacyHref: string, legalHref: string, sourceUrl: string, links: list<array{href: string}>} */
    private function footer(): array
    {
        /** @var array{versionHref: string, helpHref: string, privacyHref: string, legalHref: string, sourceUrl: string, links: list<array{href: string}>} $footer */
        $footer = $this->get('/hilfe')->assertOk()->inertiaProps('footer');

        return $footer;
    }
}
