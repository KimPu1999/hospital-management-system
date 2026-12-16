#!/usr/bin/env bash
set -euo pipefail
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env
[[ -f "$ROOT_DIR/backend/public/index.php" ]] || { echo "ERROR: backend/public/index.php is missing." >&2; exit 1; }
for app in frontend platform-admin patient-portal; do
  [[ -x "$ROOT_DIR/$app/node_modules/.bin/next" ]] || { echo "ERROR: $app dependencies are missing. Run make setup first." >&2; exit 1; }
done
# A production build and `next dev` do not share the same webpack chunk layout.
# Remove only generated Next output so an interrupted/concurrent build cannot make
# the dev server load a stale runtime (for example, missing ./1616.js).
for app in frontend platform-admin patient-portal; do
  if [[ -f "$ROOT_DIR/$app/.next/BUILD_ID" ]]; then
    echo "Removing stale production cache for $app before dev startup."
    rm -rf "$ROOT_DIR/$app/.next"
  fi
done
require_free_port api "$API_PORT" || exit 1
require_free_port hospital "$HOSPITAL_PORT" || exit 1
require_free_port platform "$PLATFORM_PORT" || exit 1
require_free_port patient "$PATIENT_PORT" || exit 1
start_managed api "$ROOT_DIR" "$(log_file api)" php -S "127.0.0.1:${API_PORT}" -t backend/public
start_managed hospital "$ROOT_DIR/frontend" "$(log_file hospital)" npm run dev -- --hostname 127.0.0.1 -p "$HOSPITAL_PORT"
start_managed platform "$ROOT_DIR/platform-admin" "$(log_file platform)" npm run dev -- --hostname 127.0.0.1 -p "$PLATFORM_PORT"
start_managed patient "$ROOT_DIR/patient-portal" "$(log_file patient)" npm run dev -- --hostname 127.0.0.1 -p "$PATIENT_PORT"
if [[ -f "$ROOT_DIR/artisan" ]]; then
  start_managed queue "$ROOT_DIR" "$(log_file queue)" php artisan queue:work --tries=3
  start_managed reverb "$ROOT_DIR" "$(log_file reverb)" php artisan reverb:start --host=127.0.0.1 --port="${REVERB_PORT:-8080}"
  start_managed scheduler "$ROOT_DIR" "$(log_file scheduler)" php artisan schedule:work
else
  for name in queue reverb scheduler; do
    echo "UNAVAILABLE: $name not started because Laravel artisan is missing." | tee "$(log_file "$name")"
  done
fi
echo "MEDICORE development services started. Run make status and make health."
