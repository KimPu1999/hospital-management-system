#!/usr/bin/env bash
set -u
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"; failed=0
bash "$ROOT_DIR/scripts/doctor.sh" || failed=1
for app in frontend platform-admin patient-portal; do (cd "$ROOT_DIR/$app" && npm run typecheck) || failed=1; done
find "$ROOT_DIR/backend/app" "$ROOT_DIR/backend/routes" -name '*.php' -print0 2>/dev/null | xargs -0 -n1 php -l >/dev/null || failed=1
exit "$failed"
