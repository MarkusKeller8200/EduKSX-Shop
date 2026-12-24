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

    // Steckbrief, /health und /metrics folgen mit Schritt 2 des Grundgerüsts (#8)
    'routes' => ['manifest' => false, 'health' => false, 'metrics' => false],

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
