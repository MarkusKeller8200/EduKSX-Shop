#!/bin/sh
# Start des Containers. Die Rolle steht in ROLLE: web, worker, scheduler oder vorbereiten (Migrationen und Grunddaten, einmal
# vor den anderen). Mit einem eigenen Befehl läuft statt der Rolle dieser Befehl.
set -eu
cd /var/www/html

melden() { echo "[shop] $*" >&2; }

# Geheimnisse aus Dateien (Docker Secrets): NAME_FILE=/pfad setzt NAME
for name in APP_KEY DB_PASSWORD EDUKSX_METRICS_TOKEN; do
    file="$(printenv "${name}_FILE" || true)"
    [ -n "$file" ] || continue
    [ -r "$file" ] || { melden "${name}_FILE ist nicht lesbar: $file"; exit 1; }
    export "$name=$(tr -d '\r\n' < "$file")"
done

if [ -z "${APP_KEY:-}" ]; then
    case "$APP_ENV" in
        production | prod) melden "APP_KEY fehlt (docs/DEPLOY.md)."; exit 1 ;;
    esac
    # nur zum Testen: ein Schlüssel im Volume, damit Anmeldungen einen Neustart überstehen
    if [ ! -s storage/app/.app_key ]; then
        [ "$ROLLE" = vorbereiten ] || { melden "APP_KEY fehlt, zuerst die Rolle «vorbereiten» starten."; exit 1; }
        (umask 077; php -r 'echo "base64:".base64_encode(random_bytes(32));' > storage/app/.app_key)
    fi
    APP_KEY="$(cat storage/app/.app_key)"
    export APP_KEY
fi

# Einstellungen einmal je Container festschreiben; damit kennt sie auch «docker compose exec»
php artisan optimize --no-ansi --quiet

[ $# -eq 0 ] || exec "$@"

case "$ROLLE" in
    vorbereiten)
        php artisan migrate --force --no-ansi
        exec php artisan shop:einrichten --no-ansi
        ;;
    web) exec apache2-foreground ;;
    # endet jede Stunde und startet neu, damit kein Speicher anwächst
    worker) exec php artisan queue:work --tries=3 --max-time=3600 --no-ansi ;;
    scheduler) exec php artisan schedule:work --no-ansi ;;
    *) melden "Unbekannte Rolle «$ROLLE»: web, worker, scheduler oder vorbereiten."; exit 1 ;;
esac
