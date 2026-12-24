<?php

/* Einstellungen des Moduls shop. */
return [
    // Organisation der Instanz (KONZEPT-MANDANTEN V1: eine Schule, eine Instanz)
    'organization_id' => env('EDUKSX_ORGANIZATION_ID', '01937a00-0000-7000-8000-000000000001'),
    'organization_name' => env('SHOP_ORGANIZATION_NAME', 'Musterschule'),

    // Ortszeit für Kalendertage, z. B. «heute» bei Preisen und MWST-Sätzen
    'timezone' => 'Europe/Zurich',

    'accounts' => [
        'activation_hours' => 72,       // Aktivierungslink für ein neues Konto (KONZEPT-ANMELDUNG RG4)
        'recovery_minutes' => 60,       // Link und Code nach Verlust des Passkeys (PP6)
        'proof_attempts' => 5,          // Versuche mit Passwort oder Code je Konto und Viertelstunde
    ],
    // Pflichtlinks der Fusszeile (KONZEPT-MODULVORLAGE W9, W11–W13); eine leere Adresse blendet den Link aus
    'footer' => [
        'repository' => 'https://github.com/MarkusKeller8200/EduKSX-Shop',
        'issues' => env('SHOP_ISSUES_URL', 'https://github.com/MarkusKeller8200/EduKSX-Shop/issues/new/choose'),
        'pages' => env('SHOP_PAGES_URL', 'https://markuskeller8200.github.io/EduKSX-Shop/'),
        'sponsor' => env('SHOP_SPONSOR_URL', 'https://ko-fi.com/markussxch'),
        'build' => env('SHOP_BUILD'),
    ],

    'version' => [
        'stage' => env('APP_STUFE', 'dev'),
        'dev' => env('APP_VERSION'),
    ],
];
