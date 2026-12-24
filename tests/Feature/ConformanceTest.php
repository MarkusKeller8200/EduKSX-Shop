<?php

namespace Tests\Feature;

use EduKSX\Core\Logging\UseEduksxFormat;
use EduKSX\Core\Testing\AssertsConformance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Konformitätstest der EduKSX-Plattform (DB-Standard E5, API-Standard D8). */
final class ConformanceTest extends TestCase
{
    use AssertsConformance, RefreshDatabase;

    public function test_datenbank(): void
    {
        $this->assertDatabaseConforms();
        $this->assertRequiredColumnsConform();
    }

    public function test_beschreibungen_und_datenklassen(): void
    {
        $this->assertDescriptionsComplete();
        $this->assertDataClassesComplete();
        $this->assertClassificationConforms();
    }

    public function test_api(): void
    {
        $this->assertApiBasicsConform();
        $this->assertOpenApiConforms(base_path('openapi/shop-v1.json'));
    }

    public function test_rollen(): void
    {
        $this->assertRolesConform();
    }

    public function test_steckbrief_und_bereitschaft(): void
    {
        $this->assertPlatformEndpointsConform();
        $this->get('/.well-known/eduksx-module.json')->assertJsonPath('module', 'shop')->assertJsonPath('operation_mode', 'isolated');
        $this->get('/health')->assertOk();
    }

    public function test_protokoll_maskiert_personendaten(): void
    {
        $this->assertLoggingMasksPersonalData();
    }

    public function test_protokoll_im_container_maskiert_personendaten(): void
    {
        $this->assertLoggingMasksPersonalData('stderr');
    }

    public function test_jeder_kanal_maskiert_personendaten(): void
    {
        foreach (array_diff(array_keys((array) config('logging.channels')), ['null', 'emergency']) as $channel) {
            $this->assertContains(UseEduksxFormat::class, (array) config("logging.channels.{$channel}.tap"), $channel);
        }
    }

    public function test_messwerte_ohne_token_gibt_es_nicht(): void
    {
        $this->get('/metrics')->assertNotFound();
    }

    public function test_steckbrief_verweist_auf_die_api_beschreibung(): void
    {
        $url = $this->get('/.well-known/eduksx-module.json')->json('urls.openapi');
        $this->assertSame('/openapi/shop-v1.json', $url);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/json');
    }
}
