#!/usr/bin/env bash

set -euo pipefail

RUNTIME_DIR="${RUNTIME_DIR:-/srv/gerwazy/runtime-staging}"
RUNTIME_ENV_FILE="${RUNTIME_ENV_FILE:-runtime.env}"
COMPOSE_FILE="${COMPOSE_FILE:-docker-compose.prod.yml}"
HEALTHCHECK_URL="${HEALTHCHECK_URL:-https://staging.example.com/up}"
APP_IMAGE="${APP_IMAGE:?Missing APP_IMAGE (expected full image ref, e.g. registry.example.com/gerwazy/app:<tag>)}"

if [[ ! -d "$RUNTIME_DIR" ]]; then
    echo "Blad: brak katalogu runtime: $RUNTIME_DIR" >&2
    exit 1
fi

cd "$RUNTIME_DIR"

if [[ ! -f "$RUNTIME_ENV_FILE" ]]; then
    echo "Blad: brak pliku runtime env: $RUNTIME_ENV_FILE" >&2
    exit 1
fi

if [[ ! -f "$COMPOSE_FILE" ]]; then
    echo "Blad: brak pliku compose: $COMPOSE_FILE" >&2
    exit 1
fi

app_key_value="$(
    grep -E '^APP_KEY=' "$RUNTIME_ENV_FILE" | tail -n 1 | cut -d= -f2- \
    | sed -e "s/^['\"]//" -e "s/['\"]$//" -e 's/^[[:space:]]*//' -e 's/[[:space:]]*$//' \
    || true
)"
if [[ -z "$app_key_value" ]]; then
    echo "Blad: APP_KEY jest pusty w $RUNTIME_ENV_FILE." >&2
    echo "Ustaw APP_KEY przed deployem, np. APP_KEY=base64:..." >&2
    exit 1
fi

compose_cmd=(
    docker compose
    --env-file "$RUNTIME_ENV_FILE"
    -f "$COMPOSE_FILE"
)

echo "==> Deploy image: $APP_IMAGE"
APP_IMAGE="$APP_IMAGE" "${compose_cmd[@]}" pull app worker scheduler
APP_IMAGE="$APP_IMAGE" "${compose_cmd[@]}" up -d app worker scheduler

echo "==> Run migrations"
APP_IMAGE="$APP_IMAGE" "${compose_cmd[@]}" exec -T app php artisan migrate --force

echo "==> Refresh caches"
APP_IMAGE="$APP_IMAGE" "${compose_cmd[@]}" exec -T app php artisan optimize:clear
APP_IMAGE="$APP_IMAGE" "${compose_cmd[@]}" exec -T app php artisan config:cache
APP_IMAGE="$APP_IMAGE" "${compose_cmd[@]}" exec -T app php artisan route:cache
APP_IMAGE="$APP_IMAGE" "${compose_cmd[@]}" exec -T app php artisan view:cache
APP_IMAGE="$APP_IMAGE" "${compose_cmd[@]}" exec -T app php artisan queue:restart || true

echo "==> Smoke test: $HEALTHCHECK_URL"
smoke_response="$(curl --fail --silent --show-error --max-time 20 "$HEALTHCHECK_URL")"
echo "==> Smoke test response: ${smoke_response:-<empty>}"

echo "==> Deployed digest(s)"
app_container_id="$(APP_IMAGE="$APP_IMAGE" "${compose_cmd[@]}" ps -q app || true)"
if [[ -n "$app_container_id" ]]; then
    app_image_id="$(docker inspect --format '{{.Image}}' "$app_container_id" || true)"
    if [[ -n "$app_image_id" ]]; then
        docker image inspect "$app_image_id" --format '{{range .RepoDigests}}{{println .}}{{end}}' || true
    else
        docker image inspect "$APP_IMAGE" --format '{{range .RepoDigests}}{{println .}}{{end}}' || true
    fi
else
    docker image inspect "$APP_IMAGE" --format '{{range .RepoDigests}}{{println .}}{{end}}' || true
fi

echo "==> Staging deploy finished successfully"
