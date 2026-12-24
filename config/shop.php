<?php

/* Einstellungen des Moduls shop. */
return [
    // Organisation der Instanz (KONZEPT-MANDANTEN V1: eine Schule, eine Instanz)
    'organization_id' => env('EDUKSX_ORGANIZATION_ID', '01937a00-0000-7000-8000-000000000001'),
    'organization_name' => env('SHOP_ORGANIZATION_NAME', 'Musterschule'),

    'accounts' => [
        'activation_hours' => 72,       // Aktivierungslink für ein neues Konto (KONZEPT-ANMELDUNG RG4)
        'recovery_minutes' => 60,       // Link und Code nach Verlust des Passkeys (PP6)
        'proof_attempts' => 5,          // Versuche mit Passwort oder Code je Konto und Viertelstunde
    ],
];
