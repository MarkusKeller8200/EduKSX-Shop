# EduKSX-Shop

Fachmodul shop der EduKSX-Plattform: Mitarbeitende und Lehrpersonen von Schulen im Kanton Zürich bestellen Hard- und Software, besonders Klassenbestellungen, mit Freigaben und Budget.

Stand: Bestellungen laufen vom Warenkorb (#24) über die Freigabe (#25) bis zu Einkauf, Lieferung und Rechnungsbetrag (#26). Lehrmittel (#22) und Löschläufe (#27) folgen.

## Entwickeln

Nötig sind PHP 8.5 mit `pdo_pgsql`, Composer, Node 26 und PostgreSQL 18. Eine lokale Datenbank gibt es zum Beispiel mit Docker:

```bash
docker run -d --name eduksx-shop-db -p 127.0.0.1:5432:5432 -e POSTGRES_USER=shop -e POSTGRES_PASSWORD=shop -e POSTGRES_DB=shop postgres:18
docker exec eduksx-shop-db createdb -U shop shop_test
```

Danach:

```bash
composer setup      # Pakete, .env, Schlüssel, Migrationen, Oberfläche bauen
composer dev        # Server, Warteschlange und Vite starten
composer ci:check   # alle Prüfungen wie in der CI
```

Erstes Konto anlegen und den ausgegebenen Link im Browser öffnen:

```bash
php artisan shop:einrichten
php artisan shop:konto-anlegen admin@schule.example "Adele Muster" --rolle=admin
```

Passkeys gelten nur für die Adresse aus `APP_URL`, lokal also `http://localhost:8000` und nicht `127.0.0.1`. Nach Verlust
des Passkeys hilft `php artisan shop:zugang-wiederherstellen <E-Mail>`, ohne Wiederherstellungscode mit `--zuruecksetzen`.

Barrierefreiheit im Browser prüfen, mit dem Aktivierungslink eines neuen, erfundenen Kontos der Administration:

```bash
npm install --no-save playwright @axe-core/playwright
node scripts/barrierefreiheit.mjs <Link>
```

Die Tests laufen immer auf der Datenbank `shop_test` und löschen deren Inhalt. Testdaten sind immer erfunden.

## Ausprobieren und betreiben

Mit Docker läuft der Shop in einem Schritt auf dem eigenen Rechner: `docker compose -f docker/compose.lokal.yaml up --build`. Konto
anlegen, Betrieb auf einem Server, Sichern und Zurückspielen: [docs/DEPLOY.md](docs/DEPLOY.md).

## Mitmachen

Fehler, Verbesserungen und Ideen bitte über die Issue-Formulare melden. Wie Meldungen freigegeben und umgesetzt
werden, steht in [CONTRIBUTING.md](CONTRIBUTING.md) und [docs/GITHUB-ABLAUF.md](docs/GITHUB-ABLAUF.md).
Sicherheitslücken bitte nicht öffentlich melden, sondern wie in [SECURITY.md](SECURITY.md) beschrieben.

## Versionen

Änderungen stehen im [CHANGELOG.md](CHANGELOG.md). Releases entstehen nach Freigabe automatisch (`VERSION`,
Workflow `release.yml`).

## Unterstützen

[![GitHub Sponsors](docs/unterstuetzen-github-sponsors.svg)](https://github.com/sponsors/MarkusKeller8200)
[![Unterstützen auf Ko-fi](docs/unterstuetzen-ko-fi.svg)](https://ko-fi.com/markussxch)

Weitere Wege, auch ohne Geld: [docs/UNTERSTUETZEN.md](docs/UNTERSTUETZEN.md)
