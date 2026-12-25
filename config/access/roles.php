<?php

/*
| Rechte und Rollen (KONZEPT-ROLLEN RO2, RO3). Geprüft wird immer das Recht (Gate), nie die Rolle.
| Rollen und Rechte nach docs/KONZEPT-SHOP.md Kapitel 4: editor ist der Einkauf. approver wird nie vergeben, sondern folgt
| aus einer heute gültigen Zuständigkeit für ein Budget (App\Models\User::roleNames).
| Matrix: docs/ROLLEN-RECHTE.md (php artisan eduksx:rollen-rechte).
*/
return [
    'abilities' => [
        'own_account.read' => ['scope_action' => 'read', 'label' => 'Eigenes Konto und eigene Passkeys lesen'],
        'own_account.write' => ['scope_action' => 'write', 'label' => 'Eigene Passkeys, Wiederherstellungscodes und eigenes Passwort ändern'],
        'products.read' => ['scope_action' => 'read', 'label' => 'Katalog lesen'],
        'products.write' => ['scope_action' => 'write', 'label' => 'Katalog, Kategorien, Lieferanten und MWST-Sätze pflegen'],
        'own_orders.read' => ['scope_action' => 'read', 'label' => 'Eigene Bestellungen lesen'],
        'own_orders.write' => ['scope_action' => 'write', 'label' => 'Eigene Bestellungen erfassen, einreichen, zurückziehen und deren Lieferung bestätigen'],
        'free_requests.write' => ['scope_action' => 'write', 'label' => 'Freie Wünsche beim Einkauf lesen und ergänzen, ohne Begründung'],
        'purchasing.read' => ['scope_action' => 'admin', 'label' => 'Freigegebene Bestellungen im Einkauf lesen, ohne Begründung', 'class' => 'normal'],
        'purchasing.write' => ['scope_action' => 'write', 'label' => 'Beim Lieferanten bestellen, Lieferung und Rechnungsbetrag erfassen, stornieren'],
        // «read» gäbe das Recht nach RO1 auch reader; Budgets liest nur, wer zuständig ist, und die Finanzen (wie accounts.read)
        'budget_orders.read' => ['scope_action' => 'admin', 'label' => 'Bestellungen und Stand der eigenen Budgets lesen', 'class' => 'normal'],
        'budget_orders.decide' => ['scope_action' => 'write', 'label' => 'Bestellungen der eigenen Budgets freigeben, zurückgeben oder ablehnen', 'class' => 'privileged'],
        'order_texts.erase' => ['scope_action' => 'write', 'label' => 'Freitext einer Bestellung der eigenen Budgets entfernen', 'class' => 'privileged'],
        'budgets.read' => ['scope_action' => 'admin', 'label' => 'Alle Budgets lesen', 'class' => 'normal'],
        'budgets.write' => ['scope_action' => 'write', 'label' => 'Budgets, Schulhäuser, Fachschaften, Klassen und Zuständigkeiten pflegen', 'class' => 'privileged'],
        'budgets.export' => ['scope_action' => 'admin', 'label' => 'Bestellbelege abgeschlossener Bestellungen abrufen', 'class' => 'privileged'],
        'administration.access' => ['scope_action' => 'admin', 'label' => 'Administration der eigenen Organisation öffnen'],
        'accounts.read' => ['scope_action' => 'admin', 'label' => 'Konten der eigenen Organisation lesen'],
        'accounts.lock' => ['scope_action' => 'admin', 'label' => 'Konten der eigenen Organisation sperren und freigeben'],
        'accounts.export' => ['scope_action' => 'admin', 'label' => 'Auskunft über ein Konto der eigenen Organisation erstellen'],
        'system.write' => ['scope_action' => 'admin', 'label' => 'Angaben der Instanz ändern, z. B. das Impressum'],
    ],
    'roles' => [
        'reader' => ['own_account.read', 'own_account.write', 'products.read', 'own_orders.read', 'own_orders.write'],
        'approver' => ['budget_orders.read', 'budget_orders.decide', 'order_texts.erase'],
        'finance' => ['reader', 'budgets.read', 'budgets.write', 'budgets.export'],
        'editor' => ['reader', 'products.write', 'free_requests.write', 'purchasing.read', 'purchasing.write'],
        'admin' => ['editor', 'administration.access', 'accounts.read', 'accounts.lock', 'accounts.export', 'system.write'],
    ],
];
