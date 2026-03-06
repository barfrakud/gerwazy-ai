#!/usr/bin/env bash

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

chmod +x .githooks/pre-commit
git config core.hooksPath .githooks

echo "Skonfigurowano git hooks path: .githooks"
echo "Hook pre-commit uruchamia skanowanie sekretow gitleaks."
