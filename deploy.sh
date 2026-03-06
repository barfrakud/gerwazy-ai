#!/usr/bin/env bash

set -euo pipefail
set -x

echo "==> UWAGA: to jest przejsciowy hostowy deploy."
echo "==> Docelowy runtime kontenerowy powinien uzywac deploy-container.sh."

# Ustawienia ścieżki i usług
APP_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PHP_MIN="8.2"
REQUIRED_EXT=(
  "ctype" "curl" "dom" "fileinfo" "filter" "hash" \
  "mbstring" "openssl" "pcre" "pdo" "session" \
  "tokenizer" "xml"
)
SERVICES=( "nginx" "php8.2-fpm" )

cd "$APP_ROOT"

echo "==> Ustawiam właściciela (www:www) dla wszystkich śledzonych plików Git"
git ls-files -z | sudo xargs -0 chown www:www

echo "==> Ustawiam właściciela dla katalogów cache i storage"
sudo chown -R www:www bootstrap/cache storage

echo "==> Ustawiam uprawnienia (770) dla bootstrap/cache i storage"
sudo chmod -R 770 bootstrap/cache storage

echo "==> Sprawdzam wersję PHP"
if ! php -r 'exit(version_compare(PHP_VERSION, "'$PHP_MIN'", "<") ? 1 : 0);'; then
  echo "Błąd: wymagana PHP >= $PHP_MIN" >&2
  exit 1
fi

echo "==> Sprawdzam rozszerzenia PHP"
missing=()
for ext in "${REQUIRED_EXT[@]}"; do
  if ! php -m | grep -qi "^${ext}$"; then
    missing+=("$ext")
  fi
done
if (( ${#missing[@]} > 0 )); then
  echo "Błąd: brakuje rozszerzeń PHP: ${missing[*]}" >&2
  exit 1
fi

echo "==> Weryfikacja pliku .env"
if [[ ! -f .env ]]; then
  echo "Błąd: plik .env nie istnieje" >&2
  exit 1
fi
app_env=$(grep -E '^APP_ENV=' .env | cut -d= -f2)
app_debug=$(grep -E '^APP_DEBUG=' .env | cut -d= -f2)
[[ "$app_env" != "production" ]] && { echo "Błąd: APP_ENV musi być production" >&2; exit 1; }
[[ "$app_debug" != "false" ]]   && { echo "Błąd: APP_DEBUG musi być false" >&2;    exit 1; }

echo "==> Instalacja zależności PHP i JS"
composer install --no-dev --optimize-autoloader

# Próba instalacji JS zależności
set +e
npm ci
rc=$?
if [ $rc -ne 0 ]; then
  echo "npm ci nie powiodło się (kod $rc), próbuję npm install" >&2
  npm install
fi
set -e
npm run build

echo "==> Migracje i optymalizacja Laravel"
php artisan migrate --force
php artisan optimize:clear
php artisan optimize

echo "==> Przeładowanie usług"
for svc in "${SERVICES[@]}"; do
  sudo systemctl reload "$svc"
done

app_url=$(grep -E '^APP_URL=' .env | cut -d= -f2- | tr -d '"' | tr -d "'")
app_url="${app_url:-http://127.0.0.1}"
health_url="${app_url%/}/up"

echo "==> Healthcheck: $health_url"
curl --fail --silent --show-error --max-time 10 "$health_url" >/dev/null

echo "==> 🚀 Deploy ukończony pomyślnie!"
