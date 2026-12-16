#!/usr/bin/env bash
set -Eeuo pipefail
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
[[ -f "$ROOT_DIR/backend/vendor/autoload.php" ]] || { echo "ERROR: Laravel dependencies are missing; run make install." >&2; exit 1; }
[[ -n "${1:-}" ]] || { echo "ERROR: an Artisan command is required." >&2; exit 2; }
(cd "$ROOT_DIR/backend" && php artisan "$@")
