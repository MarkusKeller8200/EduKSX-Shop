# Betrieb – EduKSX-Shop

Ein Image läuft in vier Rollen (`ROLLE`), immer als Benutzer `www-data` und nie als root:

| Rolle         | Aufgabe                                                            |
| ------------- | ------------------------------------------------------------------ |
| `vorbereiten` | Migrationen und Grunddaten, einmal bei jedem Start vor den anderen |
| `web`         | Oberfläche und API auf Port 8080                                   |
| `worker`      | Warteschlange                                                      |
| `scheduler`   | geplante Aufgaben, z. B. abgelaufene Links und Protokolle löschen  |

## 1. Auf dem eigenen Rechner ausprobieren

Braucht Git und Docker, unter Windows Docker Desktop. Im Ordner des Repositorys:

```bash
docker compose -f docker/compose.lokal.yaml up --build --detach
docker compose -f docker/compose.lokal.yaml exec web php artisan shop:konto-anlegen admin@schule.example "Adele Muster" --rolle=admin
```

Der zweite Befehl gibt einen Link aus. Im Browser öffnen und den Passkey einrichten. Der Shop läuft unter
<http://localhost:8190>. Mit `127.0.0.1` statt `localhost` funktionieren Passkeys nicht.

Nur erfundene Personen anlegen: Das Passwort der Datenbank steht offen in der Datei, und die Verbindung läuft ohne HTTPS.

| Aufgabe                        | Befehl                                                       |
| ------------------------------ | ------------------------------------------------------------ |
| Neuen Stand übernehmen         | `git pull`, dann wieder `up --build --detach`                |
| Protokoll ansehen              | `docker compose -f docker/compose.lokal.yaml logs --tail 50` |
| Anhalten, Daten bleiben        | `docker compose -f docker/compose.lokal.yaml down`           |
| Anhalten und **Daten löschen** | `docker compose -f docker/compose.lokal.yaml down --volumes` |

## 2. Auf einem Server

> Mit echten Personendaten erst nach der Vorabkontrolle (#4) in Betrieb nehmen.

[`docker/compose.yaml`](../docker/compose.yaml) startet den Shop mit PostgreSQL 18. Davor gehört ein Reverse Proxy mit HTTPS auf
demselben Server. Er leitet an `127.0.0.1:8190` weiter und setzt `Host`, `X-Forwarded-Proto` und `X-Forwarded-For` selbst;
Werte aus dem Browser überschreibt er (bei nginx `proxy_set_header X-Forwarded-For $remote_addr`). Der Shop vertraut diesen Kopfzeilen, darum darf der Port nie direkt aus dem Netz erreichbar sein.

```bash
cd docker
cp .env.example .env        # Adresse und Name der Schule eintragen
mkdir -m 700 secrets
openssl rand -hex 32 > secrets/db_password
echo "base64:$(openssl rand -base64 32)" > secrets/app_key
chmod 644 secrets/*         # der Container liest sie als www-data; den Ordner öffnet nur Ihr Konto
export SHOP_BUILD=$(git rev-parse HEAD)
docker compose up --build --detach
docker compose exec web php artisan shop:konto-anlegen <E-Mail> "<Name>" --rolle=admin
```

Der letzte Befehl gibt den Link für die erste Administration aus. Er ist einmal gültig und geht nur an diese Person. Danach
in der Anwendung unter «System» das Impressum ausfüllen.

Passkeys hängen an der Adresse in `APP_URL`. Wechselt die Domain, müssen alle ihren Passkey neu einrichten.

**Zugriffsprotokoll:** Der Container führt keines, weil Einrichtungslinks in der Adresse stehen. Protokolliert der Reverse Proxy
Zugriffe, dort `/einrichten/` ausnehmen, bei `/katalog`, `/einkauf/` und `/api/` die Suchwörter (alles nach `?`, auch im `Referer`) weglassen und IP-Adressen höchstens 14 Tage behalten.

**Zustand:** `/up` antwortet, sobald der Shop läuft, `/health` prüft Datenbank, Migrationen, Warteschlange und Speicher.

### Aktualisieren

Zuerst sichern, dann:

```bash
git pull
export SHOP_BUILD=$(git rev-parse HEAD)
docker compose up --build --detach
```

Scheitert `vorbereiten`, starten die anderen Rollen nicht. Den Grund zeigt `docker compose logs vorbereiten`.

### Sichern

| Was         | Wie                                                                             |
| ----------- | ------------------------------------------------------------------------------- |
| Datenbank   | verschlüsselt mit den Befehlen unten                                            |
| Geheimnisse | `docker/secrets/` und `docker/.env`, ebenfalls verschlüsselt und getrennt von der Datenbank |
| Dateien     | Volume `dateien`; im Moment liegt dort nichts, was es zum Zurückspielen braucht |

```bash
set -o pipefail; umask 077; export GPG_TTY=$(tty)
mkdir -p ~/shop-sicherungen
DATEI=~/shop-sicherungen/shop-$(date +%F-%H%M%S).dump.gpg
if docker compose exec -T postgres pg_dump -U shop -Fc shop \
  | gpg --symmetric --cipher-algo AES256 --no-symkey-cache --output "$DATEI"; then
  echo "Gesichert: $DATEI"
  find ~/shop-sicherungen -name '*.dump.gpg' -mtime +29 -delete
else
  rm -f "$DATEI"; echo "FEHLER: keine Sicherung" >&2
fi
```

Nach einer gelungenen Sicherung löscht der Befehl jene, die älter als 30 Tage sind. Wer seltener sichert
oder einen Fehler sieht, löscht alte Sicherungen von Hand. `gpg` fragt nach einer Passphrase; sie gehört in den
Passwortmanager, nicht auf den Server. Die Sicherung liegt so nie unverschlüsselt auf der Platte. Sicherungen enthalten Personendaten: ausserhalb des Ordners mit dem Quellcode und in der
Schweiz aufbewahren, höchstens 30 Tage. Eine unverschlüsselte `shop.dump` aus einer früheren Anleitung bitte löschen.

### Zurückspielen

Ersetzt **alle** Daten durch den Stand der Sicherung. Darum zuerst in eine zweite Datenbank
zurückspielen; erst wenn das ohne Fehler endet, wird getauscht:

```bash
set -o pipefail; export GPG_TTY=$(tty)
docker compose exec -T postgres createdb -U shop shop_neu
gpg --decrypt --no-symkey-cache ~/shop-sicherungen/<Datei>.dump.gpg \
  | docker compose exec -T postgres pg_restore -U shop -d shop_neu --no-owner --exit-on-error \
  && echo "Vollständig zurückgespielt"
```

Nur nach «Vollständig zurückgespielt» weiter, sonst
`docker compose exec -T postgres dropdb -U shop shop_neu` und von vorne beginnen.

Was nach der Sicherung geändert wurde, wäre wieder wie vorher, auch ein Passkey auf einem verlorenen Gerät. Darum die
Konten vor dem Tausch vergleichen; `<` steht vor dem Stand der Sicherung, `>` vor dem heutigen:

```bash
docker compose stop web worker scheduler
konten() { docker compose exec -T postgres psql -U shop -d "$1" -v ON_ERROR_STOP=1 -Atc \
  "SELECT u.email, u.role, u.disabled_at IS NOT NULL AS gesperrt, md5(concat(u.password, '|', u.recovery_codes)) AS geheim,
     (SELECT string_agg(p.id::text, ' ' ORDER BY p.id) FROM auth_passkeys p WHERE p.account_id = u.id::text) AS passkeys
   FROM users u ORDER BY u.email" || echo "FEHLER: $1 nicht lesbar"; }
diff <(konten shop_neu) <(konten shop) && echo "Konten sind gleich"
```

Jedem Konto mit einem Unterschied vor dem Tausch Passkeys und Codes entziehen. Lässt sich die bisherige Datenbank nicht
mehr lesen, gilt das für alle Konten, die seit der Sicherung geändert worden sein könnten:

```bash
docker compose exec -T postgres psql -U shop -d shop_neu -v ON_ERROR_STOP=1 --single-transaction \
  -c "DELETE FROM auth_passkeys WHERE account_id IN (SELECT id::text FROM users WHERE email IN ('<E-Mail>'))" \
  -c "UPDATE users SET recovery_codes = NULL WHERE email IN ('<E-Mail>')"
```

Nach dem Tausch richten diese Personen den Zugang mit `shop:zugang-wiederherstellen <E-Mail> --zuruecksetzen` neu ein.
Gesperrte und gelöschte Konten sowie geänderte Rollen stellt die Administration danach wieder richtig.

Dann tauschen:

```bash
docker compose stop web worker scheduler \
  && docker compose exec -T postgres psql -U shop -d shop_neu -v ON_ERROR_STOP=1 \
       -c 'TRUNCATE sessions, account_setups, cache, cache_locks' \
  && docker compose exec -T postgres psql -U shop -d postgres -v ON_ERROR_STOP=1 --single-transaction \
       -c 'ALTER DATABASE shop RENAME TO shop_alt' -c 'ALTER DATABASE shop_neu RENAME TO shop' \
  && echo "Getauscht" || echo "FEHLER: nicht getauscht, die bisherige Datenbank ist noch da" >&2
docker compose up --detach
```

Alte Sitzungen und Einrichtungslinks leert der erste Befehl. Die bisherige Datenbank heisst danach `shop_alt`. Weitere
Daten, die nach der Sicherung gelöscht wurden, löschen Sie nochmals. Erst wenn alles geprüft ist, `shop_alt` löschen, denn
auch sie enthält Personendaten: `docker compose exec -T postgres dropdb -U shop shop_alt`. Ein `shop_alt` von früher
verhindert den nächsten Tausch.

## 3. Störungen

| Zeichen                                 | Abhilfe                                                                                                       |
| --------------------------------------- | ------------------------------------------------------------------------------------------------------------- |
| «APP_KEY fehlt» oder «nicht lesbar»     | `docker/secrets/app_key` anlegen bzw. mit `chmod 644` lesbar machen                                           |
| Port 8190 belegt                        | auf dem Server `SHOP_PORT` in `docker/.env` ändern                                                            |
| Passkey wird nicht angeboten            | Adresse im Browser muss genau `APP_URL` sein, mit HTTPS oder `localhost`                                      |
| Administration hat den Passkey verloren | `docker compose exec web php artisan shop:zugang-wiederherstellen <E-Mail>`, ohne Codes mit `--zuruecksetzen` |

## 4. Noch offen

| Punkt                                                                                               | Status |
| --------------------------------------------------------------------------------------------------- | ------ |
| Signiertes Image je Release aus einer Registry statt Bau auf dem Server (KONZEPT-PLATTFORM §6)      | Offen  |
| Verschlüsselte Sicherung aus `eduksx/core` und Liste in der Administration (KONZEPT-DATENSICHERUNG) | Offen  |
| Ausrollen über die Umgebungen «test» und «produktion» auf GitHub, sobald es einen Server gibt       | Offen  |
