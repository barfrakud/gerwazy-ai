#!/usr/bin/env bash

set -euo pipefail

APP_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
COMPOSE_FILE="${COMPOSE_FILE:-docker-compose.prod.yml}"
RUNTIME_ENV_FILE="${RUNTIME_ENV_FILE:-docker/runtime.env}"

cd "$APP_ROOT"

if [[ ! -f "$COMPOSE_FILE" ]]; then
  echo "Blad: brak pliku compose: $COMPOSE_FILE" >&2
  exit 1
fi

if [[ ! -f "$RUNTIME_ENV_FILE" ]]; then
  echo "Blad: brak pliku srodowiska runtime: $RUNTIME_ENV_FILE" >&2
  echo "Skopiuj docker/runtime.env.example do pliku runtime poza repo lub ustaw RUNTIME_ENV_FILE." >&2
  exit 1
fi

set -a
# shellcheck disable=SC1090
. "$RUNTIME_ENV_FILE"
set +a

if [[ -z "${APP_KEY:-}" ]]; then
  echo "Blad: APP_KEY jest pusty w $RUNTIME_ENV_FILE" >&2
  echo "Ustaw APP_KEY przed uruchomieniem deployu kontenerowego." >&2
  exit 1
fi

APP_URL="${APP_URL:-http://127.0.0.1:8000}"
HEALTH_URL="${APP_URL%/}/up"

compose_cmd=(
  docker compose
  --env-file "$RUNTIME_ENV_FILE"
  -f "$COMPOSE_FILE"
)

echo "==> Aktualizuje kontenery runtime z: $COMPOSE_FILE"
"${compose_cmd[@]}" pull
"${compose_cmd[@]}" up -d

echo "==> Uruchamiam migracje"
"${compose_cmd[@]}" exec -T app php artisan migrate --force

echo "==> Odswiezam cache aplikacji"
"${compose_cmd[@]}" exec -T app php artisan optimize:clear
"${compose_cmd[@]}" exec -T app php artisan config:cache
"${compose_cmd[@]}" exec -T app php artisan route:cache
"${compose_cmd[@]}" exec -T app php artisan view:cache

echo "==> Restartuje worker kolejki"
"${compose_cmd[@]}" exec -T app php artisan queue:restart || true

echo "==> Smoke test: $HEALTH_URL"
curl --fail --silent --show-error --max-time 15 "$HEALTH_URL" >/dev/null

echo "==> Deploy kontenerowy zakonczony pomyslnie"
