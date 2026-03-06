#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
ENV_FILE="${1:-$ROOT_DIR/.env.ci}"
DB_FILE="${2:-$ROOT_DIR/database/database-ci.sqlite}"

if [[ "$ENV_FILE" != /* ]]; then
    ENV_FILE="$ROOT_DIR/$ENV_FILE"
fi

if [[ "$DB_FILE" != /* ]]; then
    DB_FILE="$ROOT_DIR/$DB_FILE"
fi

mkdir -p "$(dirname "$ENV_FILE")" "$(dirname "$DB_FILE")"
: > "$DB_FILE"

cat > "$ENV_FILE" <<EOF
APP_NAME="Gerwazy"
APP_ENV=ci
APP_KEY=base64:AAECAwQFBgcICQoLDA0ODxAREhMUFRYXGBkaGxwdHh8=
APP_DEBUG=false
APP_URL=http://localhost

LOG_CHANNEL=stack
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=warning

DB_CONNECTION=sqlite
DB_DATABASE=$DB_FILE

BROADCAST_DRIVER=log
CACHE_DRIVER=array
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
SESSION_DRIVER=array
SESSION_LIFETIME=120

MAIL_MAILER=array

TELESCOPE_ENABLED=false

OPENAI_API_KEY=test-ci-key
OPENAI_ADMIN_KEY=
OPENAI_ORGANIZATION=
OPENAI_BASE_URL=https://api.openai.com/v1
PROMPTS_LIBRARY_URL=https://raw.githubusercontent.com/f/prompts.chat/main/prompts.csv
MODELS_PRICING_URL=https://developers.openai.com/api/docs/pricing
EOF

echo "Prepared Laravel CI environment in $ENV_FILE"
echo "SQLite database file: $DB_FILE"
