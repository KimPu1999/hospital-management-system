#!/usr/bin/env bash
set -u
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT_DIR"
failed=0
if command -v composer >/dev/null 2>&1 && [[ -f backend/composer.json && -f backend/vendor/autoload.php ]]; then (cd backend && composer test) || failed=1; else echo "BLOCKED backend tests: Composer dependencies are unavailable"; failed=1; fi
for app in frontend platform-admin patient-portal; do
  if [[ -f "$app/package.json" ]]; then (cd "$app" && npm run typecheck) || failed=1; else echo "BLOCKED $app tests: package missing"; failed=1; fi
done
exit "$failed"
