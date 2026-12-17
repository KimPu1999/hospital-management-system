#!/usr/bin/env bash
set -Eeuo pipefail
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
[[ -f "$ROOT_DIR/backend/composer.json" ]] || { echo "ERROR: backend/composer.json is missing." >&2; exit 1; }
command -v composer >/dev/null 2>&1 || { echo "ERROR: Composer is not installed." >&2; exit 1; }
command -v php >/dev/null 2>&1 || { echo "ERROR: PHP is not installed or is not on PATH." >&2; exit 1; }
COMPOSER_BIN="$(command -v composer)"
(cd "$ROOT_DIR/backend" && php "$COMPOSER_BIN" install --prefer-dist --no-interaction)
command -v npm >/dev/null 2>&1 || { echo "ERROR: npm is not installed." >&2; exit 1; }
for app in frontend platform-admin patient-portal; do
  [[ -f "$ROOT_DIR/$app/package.json" ]] || { echo "ERROR: $app/package.json is missing." >&2; exit 1; }
  (cd "$ROOT_DIR/$app" && if [[ -f package-lock.json ]]; then npm ci --ignore-scripts; else npm install --ignore-scripts; fi)
done
