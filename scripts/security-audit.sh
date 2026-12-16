#!/usr/bin/env bash
set -u
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"; failed=0
if command -v composer >/dev/null 2>&1 && [[ -f "$ROOT_DIR/backend/composer.lock" ]]; then (cd "$ROOT_DIR/backend" && composer audit --locked --no-interaction) || failed=1; else echo "BLOCKED Composer audit: backend/composer.lock or Composer is unavailable."; failed=1; fi
for app in frontend platform-admin patient-portal; do if command -v npm >/dev/null 2>&1 && [[ -f "$ROOT_DIR/$app/package-lock.json" ]]; then (cd "$ROOT_DIR/$app" && npm audit --omit=dev --audit-level=high) || failed=1; else echo "BLOCKED npm audit: $app lockfile/npm unavailable."; failed=1; fi; done
exit "$failed"
