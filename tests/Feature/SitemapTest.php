<?php

namespace Tests\Feature;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Routes;
use Tests\TestCase;

/** Sitemap, robots.txt und Suchmaschinen (KONZEPT-MODULVORLAGE §4.5). */
final class SitemapTest extends TestCase
{
    /** Adresse → Grund, warum sie nicht in der Sitemap steht */
    private const array EXCEPTIONS = [
        'sitemap' => 'die Seite selbst',
        'openapi/shop-v1.json' => 'Datei, verlinkt unter /entwickler',
        'budgets/neu' => 'Taste unter /budgets',
        'budgets/belege/{id}/pdf' => 'Datei, Taste unter /budgets/belege',
        'einkauf/bestellungen/neu' => 'Taste unter /einkauf/bestellungen',
        'einkauf/bestellungen/{id}' => 'einzelne Sammelbestellung, Taste unter /einkauf/bestellungen',
        'einkauf/bestellungen/{id}/pdf' => 'Datei, Taste auf der Sammelbestellung',
        'budgets/{id}' => 'einzelnes Budget, Taste unter /budgets',
        'bestellungen/{id}' => 'einzelne Bestellung, Taste unter /bestellungen',
        'freigaben/{id}' => 'einzelne Freigabe, Taste unter /freigaben',
        'einkauf/wuensche/{id}' => 'einzelne Bestellung, Taste unter /einkauf/wuensche',
        'einkauf/import/vorlage' => 'Datei, verlinkt unter /einkauf/import',
        'einrichten/{token}' => 'leitet auf /einrichten um',
    ];

    public function test_jede_seite_steht_in_der_sitemap(): void
    {
        $sources = (string) file_get_contents(resource_path('js/lib/nav.tsx')).file_get_contents(resource_path('js/pages/info/sitemap.tsx'));
        $pages = collect(Routes::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => in_array('GET', $route->methods(), true) && in_array('web', $route->gatherMiddleware(), true))
            ->map(fn (Route $route): string => $route->uri());
        $this->assertSame([], array_values(array_diff(array_keys(self::EXCEPTIONS), $pages->all())), 'Ausnahme ohne Seite');

        $missing = $pages->reject(fn (string $uri): bool => isset(self::EXCEPTIONS[$uri]) || str_contains($sources, "'/".ltrim($uri, '/')."'"))->values()->all();
        $this->assertSame([], $missing);
    }

    public function test_ausserhalb_der_produktion_wird_nichts_indexiert(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSeeText('Disallow: /')->assertDontSeeText('Allow: /hilfe');
        $this->get('/sitemap.xml')->assertNotFound();
        $this->get('/hilfe')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_in_der_produktion_stehen_nur_oeffentliche_seiten_in_sitemap_xml(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config(['app.env' => 'production', 'app.url' => 'https://shop.schule.example']);

        $xml = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<loc>https://shop.schule.example/hilfe</loc>', $xml);
        foreach (['anmelden', 'konto', 'admin', 'einrichten', 'api'] as $private) {
            $this->assertStringNotContainsString("example/{$private}", $xml);
        }
    }
}
