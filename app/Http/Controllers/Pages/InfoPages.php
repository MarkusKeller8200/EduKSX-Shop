<?php

namespace App\Http\Controllers\Pages;

use App\Http\Controllers\Controller;
use App\Support\AppVersion;
use App\Support\InstanceSettings;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Inertia\Inertia;
use Inertia\Response;

/** Pflichtseiten der Plattform (KONZEPT-MODULVORLAGE W1–W8), ohne Anmeldung lesbar und ohne Personendaten. */
class InfoPages extends Controller
{
    public function help(): Response
    {
        return Inertia::render('info/hilfe');
    }

    public function privacy(): Response
    {
        return Inertia::render('info/datenschutz', [
            'imprint' => InstanceSettings::imprint(),
            'activationHours' => (int) config('shop.accounts.activation_hours'),
            'securityLogDays' => (int) config('eduksx.security_log.retention_days'),
            'accountLogYears' => intdiv((int) config('eduksx.security_log.retention.roles'), 365),
        ]);
    }

    public function legal(): Response
    {
        return Inertia::render('info/rechtliches');
    }

    public function imprint(): Response
    {
        return Inertia::render('info/impressum', ['imprint' => InstanceSettings::imprint(), 'labels' => InstanceSettings::IMPRINT]);
    }

    public function ai(): Response
    {
        return Inertia::render('info/ki');
    }

    public function versions(): Response
    {
        return Inertia::render('info/versionen', ['current' => AppVersion::current()]);
    }

    public function developers(): Response
    {
        return Inertia::render('info/entwickler');
    }

    /** API-Beschreibung mit Scalar (API-Standard D4), selbst ausgeliefert, ohne Telemetrie und fremde Schriften. */
    public function api(ViewFactory $views): View
    {
        return $views->make('api-docs');
    }

    public function sitemap(): Response
    {
        return Inertia::render('info/sitemap');
    }
}
