# Changelog – EduKSX-Shop

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/), Versionen nach
[Semantic Versioning](https://semver.org/lang/de/) (MAJOR.MINOR.PATCH). Neue Einträge kommen laufend unter
**Unveröffentlicht**; `python3 .github/blueprint/release.py set X.Y.Z --commit` macht daraus eine Version.

## [Unveröffentlicht]

### Neu

- Laravel-Grundgerüst, Schritt 1 (#8): Laravel 13 mit `eduksx/core`, Inertia, React und `@eduksx/ui`, eine Startseite, Fehlerseiten und PostgreSQL 18 in allen Umgebungen.
- Steckbrief unter `/.well-known/eduksx-module.json`, Betriebsstand unter `/health` und Messwerte unter `/metrics` (nur mit Token) (#8, Schritt 2).
- API-Beschreibung `openapi/shop-v1.json` als Gerüst, noch ohne Endpunkte.
- Anmeldung mit Passkey (#8, Schritt 3): Fingerabdruck, Gesicht, PIN oder Sicherheitsschlüssel; ein Passwort allein öffnet nichts. Ein neues Konto richtet Passkey, Passwort und acht Wiederherstellungscodes über einen einmaligen Link ein.
- Seite «Mein Konto» für Passkeys, Codes und Passwort sowie «Benutzer» zum Sperren und Freigeben von Konten der eigenen Schule. Heikle Änderungen verlangen eine frische Bestätigung mit dem Passkey.
- Rollen `reader`, `editor` und `admin` mit der Übersicht `docs/ROLLEN-RECHTE.md`, Trennung der Organisationen, Historie und Sicherheitsprotokoll.
- Befehle `shop:einrichten`, `shop:konto-anlegen` und `shop:zugang-wiederherstellen`.
- Oberfläche mit Seitenleiste, Suche nach Seiten und Fusszeile (#8, Schritt 4). Dazu die Seiten Hilfe, Datenschutz, Rechtliches, Impressum, KI-Hinweise, «Das ist neu», Für Entwickler, API-Beschreibung und Sitemap, alle ohne Anmeldung lesbar.
- Administration unter `/admin` mit dem Recht `administration.access`: Übersicht nur mit Zahlen, Benutzer und System. Unter System pflegt die Schule die Angaben für das Impressum.
- Image für den Betrieb mit den Rollen `web`, `worker`, `scheduler` und `vorbereiten`, nie als root (#8, Schritt 5). `docker/compose.lokal.yaml` startet den Shop zum Ausprobieren, `docker/compose.yaml` auf einem Server; Anleitung in `docs/DEPLOY.md`.
- «Meine Daten» unter «Mein Konto»: die Angaben zum eigenen Konto herunterladen, auch Anmeldungen und Änderungen (#8, Schritt 6). Für Gesuche per Brief erstellt die Administration mit dem neuen Recht `accounts.export` eine Auskunft, ohne Anmeldungen und eigene Handlungen der Person. Jede Auskunft steht im Sicherheitsprotokoll.
- Verzeichnis der Bearbeitungen (`docs/DATENSCHUTZ-VERZEICHNIS.md`) aus dem Code, Nachweis für das ISMS der Schule (`docs/NACHWEIS-ISMS.md`) und `docs/DATENSCHUTZ.md` mit dem heutigen Stand.
- `robots.txt` und `sitemap.xml`: Suchmaschinen sehen nur öffentliche Seiten und nur in der Produktion.
- Katalog (#21): Alle mit einem Konto suchen und filtern Artikel mit Preis inkl. MWST. Der Einkauf (Rolle `editor`) pflegt Artikel, Kategorien, Lieferanten und MWST-Sätze unter `/einkauf` mit den neuen Rechten `products.read` und `products.write`.
- Import von Artikeln aus CSV oder Excel (#21) mit Vorschau: neu, geändert, fehlerhaft. Gespeichert wird erst beim Übernehmen, die Datei selbst nie. `shop:einrichten` legt die MWST-Sätze 8,1 % und 2,6 % an.
- API: Katalog und Auswahl zum Bestellen (#37): Artikel suchen und filtern (`/api/v1/org/products`), Kategorien, Schulhäuser und Klassen sowie die heute gültigen Budgets lesen. Budgets stehen ohne Kredit und Stand da.
- API für eigene Bestellungen (#32): `/api/v1/me/orders` listet, liest und erfasst eigene Bestellungen, mit denselben Regeln wie die Oberfläche. Der `Idempotency-Key` ist Pflicht: Dieselbe Anfrage zweimal ergibt eine Bestellung. Angemeldet wird vorerst mit der Sitzung aus der Oberfläche. Beschreibung unter `/api/docs`.
- Einkauf (#26): Unter «Bestellen» fasst der Einkauf freigegebene Positionen mehrerer Bestellungen je Lieferant zusammen, mit Nummer und PDF ohne Namen. Wird eine Bestellung mehr als 10 % und mehr als CHF 50 teurer als freigegeben, braucht sie eine neue Freigabe. Lieferungen bestätigt die bestellende Person oder der Einkauf, auch in Teilen; der Rest lässt sich mit Grund stornieren. Der Rechnungsbetrag je Budget schliesst ab und zählt als verbraucht; ihn erfasst nie, wer bestellt oder freigegeben hat. Die Finanzen laden ab dem Abschluss einen Bestellbeleg mit den Freigaben, jeder Abruf steht im Protokoll. Ab CHF 100'000 je Lieferant und Jahr erscheint ein Hinweis zum Vergaberecht. Alle Grenzen stehen unter Administration › System. Neue Rechte `purchasing.read`, `purchasing.write` und `budgets.export`.
- Freigabe und Budgetstand (#25): Unter «Freigaben» entscheiden die Zuständigen eines Budgets: freigeben, zurückfragen oder ablehnen. Ab CHF 1'000 (einstellbar unter Administration › System) oder über das verfügbare Budget hinaus braucht es zwei verschiedene Personen, über das Budget hinaus auch einen Grund. Die eigene Bestellung gibt immer jemand anderes frei, nach einer Rückfrage beginnt die Freigabe von vorn. Nach 5 Arbeitstagen gilt eine Bestellung als überfällig. «Budgets» zeigt beantragt, reserviert, verbraucht und verfügbar. Zuständige entfernen Freitexte über die Bestellnummer. Neue Rechte `budget_orders.decide` und `order_texts.erase`.
- Warenkorb und Klassenbestellung (#24): Alle mit einem Konto legen Artikel in den Warenkorb, rechnen Mengen aus der Anzahl Kinder und reichen mit Budget, Lieferort und Begründung ein. Einen freien Wunsch ergänzt zuerst der Einkauf oder stellt eine Rückfrage. Unter «Meine Bestellungen» sieht jede Person nur die eigenen, zieht sie zurück oder bestellt nochmals. Neue Rechte `own_orders.read`, `own_orders.write` und `free_requests.write`.
- Budgets (#23): Die neue Rolle `finance` führt Schulhäuser, Fachschaften, Klassen und Budgets und ordnet Freigebende mit Beginn und Ende zu. Unter zwei Personen warnt der Shop. Niemand ordnet sich selbst zu oder ändert ein Budget, für das er oder sie zuständig ist. Das Recht der Freigebenden (`approver`) folgt aus der Zuständigkeit. Neue Rechte `budgets.read`, `budgets.write` und `budget_orders.read`.
- Fehlermeldungen in Formularen auf Deutsch; ändern zwei Personen denselben Eintrag, geht keine Änderung verloren.

### Geändert

- `eduksx/core` auf 0.19.0 (bisher 0.13.0), mit zwei neuen, leeren Tabellen. Die Migrationen laufen beim Start. Der Eintrag zu «Meine Daten» im
  Sicherheitsprotokoll nennt neu den Zweck und eine Nummer aus dem Datum, ohne Angaben zur Person.

### Behoben

- Wer einen Passkey entfernt, meldet damit alle anderen Sitzungen ab, zum Beispiel auf einem verlorenen Gerät.
- `shop:konto-anlegen` gibt für ein Konto mit Passwort keinen neuen Link mehr aus; dafür gibt es `shop:zugang-wiederherstellen` mit zweitem Nachweis.
- Ein unterbrochener Aktivierungslink verlangt das bereits gesetzte Passwort; der Link allein genügt dann nicht mehr.
- Sperren zieht einen offenen Einrichtungslink zurück. Abgelaufene Sitzungen und Zähler löscht der Zeitplan stündlich.
- `docs/DEPLOY.md` tauscht beim Zurückspielen erst nach dem Vergleich der Konten und behält die bisherige Datenbank bis zur Kontrolle.
- Sicherungen der Datenbank gelangen nicht mehr in das Image; `docs/DEPLOY.md` sichert neu verschlüsselt und ausserhalb des Quellcodes.
- Datenschutzerklärung und Hilfe nennen den Abgleich von Passkeys über Apple, Google oder Microsoft.

### Betrieb

- Schutzbedarf im Projekt durchgehend «vertraulich».
- Neuer Job «barrierefreiheit» in der CI: axe-core prüft alle Seiten hell und dunkel, auf Handy und Bildschirm.
- Neuer Job «image» in der CI: baut das Image und startet alle Rollen. Dependabot verfolgt neu auch die Basis-Images.
- Neue Einstellungen `APP_STUFE`, `APP_VERSION`, `SHOP_BUILD`, `SHOP_ISSUES_URL`, `SHOP_PAGES_URL` und `SHOP_SPONSOR_URL` für die Fusszeile.

- Der Steckbrief nennt neu die Stufe «vertraulich», weil das Modul Passwort-Hashes und Codes speichert (Datenschutz-Konzept DZ1).
- Eigener Workflow `ci` mit PHP 8.5, Node 26 und PostgreSQL 18 anstelle von «pruefungen»; Prüfbefehl ist `composer ci:check`, neu auch mit dem Linter für die API-Beschreibung und dem Konformitätstest der EduKSX-Plattform.
- Dependabot verfolgt neu auch die Pakete von Composer und npm.

### Sicherheit

- `vite-plus` 1.12.0 samt Vite-Alias behebt Sicherheitsmeldungen im Werkzeug für das Bauen der Oberfläche.
- `egulias/email-validator` 4.0.7 behebt zwei Sicherheitsmeldungen: eingeschleuste SMTP-Befehle und hohe Rechenlast durch präparierte Adressen.
