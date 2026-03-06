#!/usr/bin/env bash

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

if ! command -v gitleaks >/dev/null 2>&1; then
    echo "Blad: wymagane narzedzie 'gitleaks' nie jest dostepne w PATH." >&2
    echo "Zainstaluj gitleaks i uruchom ponownie skanowanie sekretow." >&2
    exit 127
fi

mode="${1:-repo}"

case "$mode" in
    repo)
        gitleaks dir --source . --redact --no-banner
        ;;
    staged|--staged)
        mapfile -t staged_files < <(git diff --cached --name-only --diff-filter=ACMRTUXB)

        if [[ "${#staged_files[@]}" -eq 0 ]]; then
            echo "Brak plikow staged do skanowania."
            exit 0
        fi

        tmp_dir="$(mktemp -d)"
        cleanup() {
            rm -rf "$tmp_dir"
        }
        trap cleanup EXIT

        for path in "${staged_files[@]}"; do
            mkdir -p "$tmp_dir/$(dirname "$path")"
            git show ":$path" > "$tmp_dir/$path"
        done

        gitleaks dir --source "$tmp_dir" --redact --no-banner
        ;;
    *)
        echo "Uzycie: $0 [repo|staged]" >&2
        exit 2
        ;;
esac
