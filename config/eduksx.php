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
        'roles' => [],
        'events_emitted' => [],
        'events_consumed' => [],
        // Geheimnisse der Anmeldung (Passwort-Hash, Codes) sind nach DZ1 mindestens vertraulich
        'classification' => 'confidential',
        'data_license' => null,
        'urls' => [
            'openapi' => '/openapi/shop-v1.json',
            'security_contact' => 'https://github.com/MarkusKeller8200/EduKSX-Shop/security',
        ],
        'ui' => null,
    ],

    'access' => require __DIR__.'/access/roles.php',

    'health' => [
        'checks' => ['database', 'migrations', 'queue', 'storage'],
        'critical' => ['database', 'migrations'],
    ],

    // /metrics antwortet nur mit EDUKSX_METRICS_TOKEN, sonst 404
    'routes' => ['manifest' => true, 'health' => true, 'metrics' => true],

    'history' => ['table' => 'data_changes'],

    // Feldnamen, deren Werte in Protokollen immer maskiert werden
    'logging' => [
        'mask_keys' => ['email', 'name', 'label', 'account', 'code', 'proof', 'password', 'token', 'token_hash', 'secret', 'setup_link', 'credential'],
        'package' => [
            'public_key' => env('EDUKSX_SUPPORT_PUBLIC_KEY'),
            'sources' => null,
            'directory' => null,
            'max_days' => 31,
            'max_bytes' => 20 * 1024 * 1024,
            'retention_days' => 30,
        ],
    ],

    'security_log' => [
        'table' => 'security_events',
        'retention_days' => 365,
        'retention' => ['roles' => 1825, 'approvals' => 1825, 'sensitive' => 1825, 'emergency' => 1825, 'holds' => 365],
        // eine Zuständigkeit gibt das Recht approver, darum wie eine Rolle
        'categories' => ['account.' => 'roles', 'budget.approver_' => 'roles', 'export.' => 'sensitive'],
        'end_actions' => [],
        'max_days' => 3650,
        'denied_window_minutes' => 60,
        'allowed_window_minutes' => 60,
    ],

    // Das Modul versendet noch keine Mails
    'mail_log' => ['enabled' => false, 'table' => 'mail_log', 'retention_days' => 90, 'namespaces' => [], 'kinds' => []],

    // Aufräumarbeiten von Core (Fristen der Protokolle)
    'schedule' => true,

    // Lokale Anmeldung mit Passkey-Pflicht (KONZEPT-ANMELDUNG §3a, §3d)
    'auth' => [
        'local' => true,
        'admin_paths' => ['admin', 'admin/*'],
        'login_path' => '/anmelden',
        'password_blocklist' => env('EDUKSX_PASSWORD_BLOCKLIST'),
        'step_up_minutes' => 10,
        // rp_id und Herkunft folgen aus APP_URL; ein Wechsel der Domain macht alle Passkeys ungültig
        'passkeys' => ['rp_id' => env('EDUKSX_PASSKEYS_RP_ID'), 'rp_name' => null, 'origins' => []],
    ],

    // robots.txt und sitemap.xml: nur öffentliche Seiten, nur in der Produktion (KONZEPT-MODULVORLAGE S5, S6)
    'search_index' => [
        'enabled' => true,
        'public_paths' => ['/', '/hilfe', '/datenschutz', '/rechtliches', '/impressum', '/ki', '/versionen', '/entwickler'],
        'asset_paths' => ['/build/'],
        'setting' => null,
    ],

    'security_headers' => [
        'frame_src' => ["'none'"],
        'hsts' => 'max-age=31536000; includeSubDomains',
    ],
];
