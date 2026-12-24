<?php

/*
| Konfiguration von eduksx/core (Vorlage: vendor/eduksx/core/config/eduksx.php). Core ergänzt nur fehlende Abschnitte
| der obersten Ebene; ein hier genannter Abschnitt ist deshalb vollständig.
*/
return [
    // Modulschlüssel aus dem Modulregister, nie ändern
    'module' => 'shop',

    // leer = Datei VERSION
    'version' => env('EDUKSX_VERSION'),

    // Steckbrief GET /.well-known/eduksx-module.json: öffentlich, keine Geheimnisse
    'manifest' => [
        'name' => 'EduKSX-Shop',
        'operation_mode' => 'isolated',
        'standards' => ['db' => '1.6', 'api' => '1.4'],
        'api_versions' => ['v1'],
        'scopes_offered' => [],
        'scopes_required' => [],
        // Rollen und Rechte folgen mit Schritt 3 (#8)
        'roles' => [],
        'events_emitted' => [],
        'events_consumed' => [],
        'classification' => 'internal',
        'data_license' => null,
        'urls' => [
            'openapi' => '/openapi/shop-v1.json',
            'security_contact' => 'https://github.com/MarkusKeller8200/EduKSX-Shop/security',
        ],
        'ui' => null,
    ],

    'health' => [
        'checks' => ['database', 'migrations', 'queue', 'storage'],
        'critical' => ['database', 'migrations'],
    ],

    // /metrics antwortet nur mit EDUKSX_METRICS_TOKEN, sonst 404
    'routes' => ['manifest' => true, 'health' => true, 'metrics' => true],

    // Aufräumarbeiten von Core brauchen dessen Tabellen; sie folgen mit Schritt 3 (#8)
    'schedule' => false,

    // Suchmaschinen erst mit den öffentlichen Pflichtseiten (Schritt 4)
    'search_index' => [
        'enabled' => false,
        'public_paths' => [],
        'asset_paths' => ['/build/'],
        'setting' => null,
    ],

    'security_headers' => [
        'frame_src' => ["'none'"],
        'hsts' => 'max-age=31536000; includeSubDomains',
    ],
];
