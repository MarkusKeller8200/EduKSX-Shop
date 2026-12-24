<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

final class PlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_startseite_zeigt_die_oberflaeche_mit_schutzkopfzeilen(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy')
            ->assertInertia(fn (AssertableInertia $page) => $page->component('start')->where('name', 'EduKSX-Shop'));
    }

    public function test_unbekannte_adresse_zeigt_die_fehlerseite(): void
    {
        $this->get('/gibt-es-nicht')->assertNotFound()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('fehler')->where('code', 404)->where('status', null));
    }

    public function test_api_antwortet_bei_fehlern_mit_problem_json(): void
    {
        $this->getJson('/api/v1/gibt-es-nicht')->assertNotFound()
            ->assertHeader('Content-Type', 'application/problem+json');
    }

    public function test_betriebspruefung_antwortet(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_tests_laufen_auf_postgresql_mit_eigener_datenbank(): void
    {
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->assertSame('shop_test', DB::connection()->getDatabaseName());
        $this->assertTrue(Schema::hasTable('sessions'));
        $this->assertTrue(Schema::hasTable('jobs'));
    }
}
