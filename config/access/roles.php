<?php

/*
| Rechte und Rollen (KONZEPT-ROLLEN RO2, RO3). Geprüft wird immer das Recht (Gate), nie die Rolle.
| Fachrollen wie Freigabe oder Einkauf legt das Konzept shop fest (#7); editor hat bis dahin dieselben Rechte wie reader.
| Matrix: docs/ROLLEN-RECHTE.md (php artisan eduksx:rollen-rechte).
*/
return [
    'abilities' => [
        'own_account.read' => ['scope_action' => 'read', 'label' => 'Eigenes Konto und eigene Passkeys lesen'],
        'own_account.write' => ['scope_action' => 'write', 'label' => 'Eigene Passkeys, Wiederherstellungscodes und eigenes Passwort ändern'],
        'accounts.read' => ['scope_action' => 'admin', 'label' => 'Konten der eigenen Organisation lesen'],
        'accounts.lock' => ['scope_action' => 'admin', 'label' => 'Konten der eigenen Organisation sperren und freigeben'],
    ],
    'roles' => [
        'reader' => ['own_account.read', 'own_account.write'],
        'editor' => ['reader'],
        'admin' => ['editor', 'accounts.read', 'accounts.lock'],
    ],
];
