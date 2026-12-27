#!/usr/bin/env bash
# Prepares the database, starts the background workers, then serves the site.
set -euo pipefail
cd "${APP_DIR:-/app/backend}"
: "${APP_SECRET:?Set APP_SECRET to a long random value and never change it}"
APP_KEY="base64:$(printf '%s' "$APP_SECRET" | openssl dgst -sha256 -binary | base64)"
export APP_KEY
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-}}"
unset APP_SECRET

ready=
for _ in 1 2 3 4 5 6; do
  if php artisan studio:prepare; then ready=yes; break; fi
  echo "Database not ready. Trying again in 5 seconds."
  sleep 5
done
[[ -n "$ready" ]] || { echo "Could not prepare the database. Check DB_URL."; exit 1; }
unset OWNER_EMAIL OWNER_PASSWORD TESTER_EMAIL TESTER_PASSWORD

keep_running() {
  while true; do "$@" || true; sleep 5; done
}
keep_running php artisan queue:work --queue=default,media --timeout=900 --memory=128 --max-time=3600 &
keep_running php artisan schedule:work &
exec "${SERVER_COMMAND:-apache2-foreground}"
