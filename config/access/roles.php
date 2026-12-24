<?php

/*
| Rechte und Rollen (KONZEPT-ROLLEN RO2, RO3). Geprüft wird immer das Recht (Gate), nie die Rolle.
| Rollen und Rechte nach docs/KONZEPT-SHOP.md Kapitel 4: editor ist der Einkauf; Finanzen und Freigabe folgen mit #23.
| Matrix: docs/ROLLEN-RECHTE.md (php artisan eduksx:rollen-rechte).
*/
return [
    'abilities' => [
        'own_account.read' => ['scope_action' => 'read', 'label' => 'Eigenes Konto und eigene Passkeys lesen'],
        'own_account.write' => ['scope_action' => 'write', 'label' => 'Eigene Passkeys, Wiederherstellungscodes und eigenes Passwort ändern'],
        'products.read' => ['scope_action' => 'read', 'label' => 'Katalog lesen'],
        'products.write' => ['scope_action' => 'write', 'label' => 'Katalog, Kategorien, Lieferanten und MWST-Sätze pflegen'],
        'administration.access' => ['scope_action' => 'admin', 'label' => 'Administration der eigenen Organisation öffnen'],
        'accounts.read' => ['scope_action' => 'admin', 'label' => 'Konten der eigenen Organisation lesen'],
        'accounts.lock' => ['scope_action' => 'admin', 'label' => 'Konten der eigenen Organisation sperren und freigeben'],
        'accounts.export' => ['scope_action' => 'admin', 'label' => 'Auskunft über ein Konto der eigenen Organisation erstellen'],
        'system.write' => ['scope_action' => 'admin', 'label' => 'Angaben der Instanz ändern, z. B. das Impressum'],
    ],
    'roles' => [
        'reader' => ['own_account.read', 'own_account.write', 'products.read'],
        'editor' => ['reader', 'products.write'],
        'admin' => ['editor', 'administration.access', 'accounts.read', 'accounts.lock', 'accounts.export', 'system.write'],
    ],
];
