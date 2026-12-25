# Rollen und Rechte – shop

> Erzeugt mit `php artisan eduksx:rollen-rechte` aus `config/eduksx.php` (`access`) – nicht von Hand ändern.
> Regeln: EduKSX-Architektur KONZEPT-ROLLEN (RO1–RO3). Geprüft wird immer das Recht, nie der Rollenname.

| Recht | Bezeichnung | Scope | Schutzklasse | `reader` | `editor` | `admin` | `approver` | `finance` | Super-Admin |
| --- | --- | --- | --- | :---: | :---: | :---: | :---: | :---: | :---: |
| `accounts.export` | Auskunft über ein Konto der eigenen Organisation erstellen | `shop:accounts.admin` | privileged |  |  | ✓ |  |  | ✓ |
| `accounts.lock` | Konten der eigenen Organisation sperren und freigeben | `shop:accounts.admin` | privileged |  |  | ✓ |  |  | ✓ |
| `accounts.read` | Konten der eigenen Organisation lesen | `shop:accounts.admin` | privileged |  |  | ✓ |  |  | ✓ |
| `administration.access` | Administration der eigenen Organisation öffnen | `shop:administration.admin` | privileged |  |  | ✓ |  |  | ✓ |
| `budget_orders.decide` | Bestellungen der eigenen Budgets freigeben, zurückgeben oder ablehnen | `shop:budget_orders.write` | privileged |  |  |  | ✓ |  | ✓ |
| `budget_orders.read` | Bestellungen und Stand der eigenen Budgets lesen | `shop:budget_orders.admin` | normal |  |  |  | ✓ |  | ✓ |
| `budgets.export` | Bestellbelege abgeschlossener Bestellungen abrufen | `shop:budgets.admin` | privileged |  |  |  |  | ✓ | ✓ |
| `budgets.read` | Alle Budgets lesen | `shop:budgets.admin` | normal |  |  |  |  | ✓ | ✓ |
| `budgets.write` | Budgets, Schulhäuser, Fachschaften, Klassen und Zuständigkeiten pflegen | `shop:budgets.write` | privileged |  |  |  |  | ✓ | ✓ |
| `free_requests.write` | Freie Wünsche beim Einkauf lesen und ergänzen, ohne Begründung | `shop:free_requests.write` | normal |  | ✓ | ✓ |  |  | ✓ |
| `order_texts.erase` | Freitext einer Bestellung der eigenen Budgets entfernen | `shop:order_texts.write` | privileged |  |  |  | ✓ |  | ✓ |
| `own_account.read` | Eigenes Konto und eigene Passkeys lesen | `shop:own_account.read` | normal | ✓ | ✓ | ✓ |  | ✓ | ✓ |
| `own_account.write` | Eigene Passkeys, Wiederherstellungscodes und eigenes Passwort ändern | `shop:own_account.write` | normal | ✓ | ✓ | ✓ |  | ✓ | ✓ |
| `own_orders.read` | Eigene Bestellungen lesen | `shop:own_orders.read` | normal | ✓ | ✓ | ✓ |  | ✓ | ✓ |
| `own_orders.write` | Eigene Bestellungen erfassen, einreichen, zurückziehen und deren Lieferung bestätigen | `shop:own_orders.write` | normal | ✓ | ✓ | ✓ |  | ✓ | ✓ |
| `products.read` | Katalog lesen | `shop:products.read` | normal | ✓ | ✓ | ✓ |  | ✓ | ✓ |
| `products.write` | Katalog, Kategorien, Lieferanten und MWST-Sätze pflegen | `shop:products.write` | normal |  | ✓ | ✓ |  |  | ✓ |
| `purchasing.read` | Freigegebene Bestellungen im Einkauf lesen, ohne Begründung | `shop:purchasing.admin` | normal |  | ✓ | ✓ |  |  | ✓ |
| `purchasing.write` | Beim Lieferanten bestellen, Lieferung und Rechnungsbetrag erfassen, stornieren | `shop:purchasing.write` | normal |  | ✓ | ✓ |  |  | ✓ |
| `system.write` | Angaben der Instanz ändern, z. B. das Impressum | `shop:system.admin` | privileged |  |  | ✓ |  |  | ✓ |

Schutzklassen: `normal`; `privileged` verlangt den zweiten Faktor; `system` nur Super-Admin.
Super-Admin: alle Rechte ausser besonders schützenswerten (–); dafür braucht auch er eine Rolle (RO3) oder den
protokollierten Notfallzugriff: je Organisation höchstens 60 Minuten, mit Step-up und Grund, Meldung an die Admins (#66).
