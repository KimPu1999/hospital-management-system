#!/usr/bin/env bash
set -Eeuo pipefail
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
EXTERNAL_NEXT_PUBLIC_API_URL_SET="${NEXT_PUBLIC_API_URL+x}"
EXTERNAL_NEXT_PUBLIC_API_URL="${NEXT_PUBLIC_API_URL-}"
load_env
START_LOCK="$STATE_DIR/start.lock"
if ! mkdir "$START_LOCK" 2>/dev/null; then
  lock_pid="$(cat "$START_LOCK/pid" 2>/dev/null || true)"
  if [[ -n "$lock_pid" ]] && kill -0 "$lock_pid" 2>/dev/null; then
    echo "ERROR: another MEDICORE startup is already running (PID $lock_pid)." >&2
    exit 1
  fi
  rm -rf "$START_LOCK"
  mkdir "$START_LOCK"
fi
echo "$$" > "$START_LOCK/pid"
release_start_lock(){ rm -rf "$START_LOCK"; }
trap release_start_lock EXIT
EXPECTED_API_URL="http://localhost:${API_PORT}/api/v1"
if [[ "$EXTERNAL_NEXT_PUBLIC_API_URL_SET" == x && "$EXTERNAL_NEXT_PUBLIC_API_URL" != "$EXPECTED_API_URL" ]]; then
  echo "ERROR: NEXT_PUBLIC_API_URL=$EXTERNAL_NEXT_PUBLIC_API_URL does not match MEDICORE_API_PORT=$API_PORT. Set both to $EXPECTED_API_URL or remove the override." >&2
  exit 1
fi
export NEXT_PUBLIC_API_URL="$EXPECTED_API_URL"
if [[ -z "${REVERB_APP_KEY:-}" || -z "${REVERB_APP_SECRET:-}" ]]; then
  echo "ERROR: REVERB_APP_KEY and REVERB_APP_SECRET must be configured for local realtime. Run make setup or set them in .env." >&2
  exit 1
fi
STARTED_SERVICES=()
cleanup_partial_start(){
  local name
  echo "Startup failed; stopping only services started by this invocation." >&2
  for ((i=${#STARTED_SERVICES[@]}-1; i>=0; i--)); do
    name="${STARTED_SERVICES[$i]}"; stop_managed_service "$name" || true
  done
}
trap cleanup_partial_start ERR
[[ -f "$ROOT_DIR/backend/public/index.php" ]] || { echo "ERROR: backend/public/index.php is missing." >&2; exit 1; }
[[ -f "$ROOT_DIR/backend/artisan" ]] || { echo "ERROR: backend/artisan is missing; Laravel API cannot start." >&2; exit 1; }
[[ -f "$ROOT_DIR/backend/vendor/autoload.php" ]] || { echo "ERROR: backend/vendor/autoload.php is missing; install Composer dependencies before make dev." >&2; exit 1; }
for app in frontend platform-admin patient-portal; do
  [[ -x "$ROOT_DIR/$app/node_modules/.bin/next" ]] || { echo "ERROR: $app dependencies are missing. Run make setup first." >&2; exit 1; }
done
# A production build, `next dev`, and an interrupted dev compile do not share a
# reliable webpack chunk layout. Remove generated Next output before starting
# an app that is not already running so the server cannot load a stale runtime
# (for example, missing ./1616.js or ./571.js). Never delete an active server's
# cache; doing so corrupts the process it is currently serving.
for app in frontend platform-admin patient-portal; do
  case "$app" in
    frontend) service=hospital;;
    platform-admin) service=platform;;
    patient-portal) service=patient;;
  esac
  running_pid="$(pid_file_pid "$service")"
  # A stale PID file must not hide a valid MEDICORE process that still owns
  # the configured port. If the PID-file process no longer passes ownership
  # checks, discard it locally and fall back to the verified port owner before
  # considering any .next cleanup. Otherwise a restart can delete the active
  # server's webpack cache and reproduce missing-chunk/module errors.
  if [[ -n "$running_pid" ]] && ! pid_matches_service "$service" "$running_pid"; then
    running_pid=''
  fi
  [[ -n "$running_pid" ]] || running_pid="$(port_owner "$(service_port "$service")")"
  if [[ -n "$running_pid" ]] && pid_matches_service "$service" "$running_pid"; then
    echo "Keeping generated Next.js cache for $app because $service is already running (PID $running_pid)."
    continue
  fi
  if [[ -d "$ROOT_DIR/$app/.next" ]]; then
    echo "Removing generated Next.js cache for $app before dev startup."
    rm -rf "$ROOT_DIR/$app/.next"
  fi
done
require_free_port api "$API_PORT" || exit 1
require_free_port hospital "$HOSPITAL_PORT" || exit 1
require_free_port platform "$PLATFORM_PORT" || exit 1
require_free_port patient "$PATIENT_PORT" || exit 1
start_and_track(){ local name="$1"; shift; start_managed "$@"; if [[ "$MEDICORE_START_RESULT" == 'started' ]]; then STARTED_SERVICES+=("$name"); fi; return 0; }
if [[ "${MEDICORE_START_REDIS:-false}" == 'true' ]]; then
  command -v redis-server >/dev/null 2>&1 || { echo "ERROR: MEDICORE_START_REDIS=true but redis-server is not installed." >&2; exit 1; }
  require_free_port redis "$REDIS_PORT" || exit 1
  mkdir -p "$STATE_DIR/redis/data"
  start_and_track redis redis "$ROOT_DIR" "$(log_file redis)" redis-server --bind 127.0.0.1 --port "$REDIS_PORT" --dir "$STATE_DIR/redis/data" --dbfilename dump.rdb --appendonly no --save 900 1 --save 300 10 --save 60 10000 --protected-mode yes --maxmemory-policy noeviction
fi
start_and_track api api "$ROOT_DIR" "$(log_file api)" php -S "${API_HOST}:${API_PORT}" -t backend/public
start_and_track hospital hospital "$ROOT_DIR/frontend" "$(log_file hospital)" ./node_modules/.bin/next dev --hostname 127.0.0.1 -p "$HOSPITAL_PORT"
start_and_track platform platform "$ROOT_DIR/platform-admin" "$(log_file platform)" ./node_modules/.bin/next dev --hostname 127.0.0.1 -p "$PLATFORM_PORT"
start_and_track patient patient "$ROOT_DIR/patient-portal" "$(log_file patient)" ./node_modules/.bin/next dev --hostname 127.0.0.1 -p "$PATIENT_PORT"
require_free_port reverb "${REVERB_SERVER_PORT:-${REVERB_PORT:-8080}}" || exit 1
start_and_track queue queue "$ROOT_DIR" "$(log_file queue)" php backend/artisan queue:work redis --queue=critical-notifications,high,default,notifications,reports,imports,exports,integrations,maintenance --sleep=1 --tries=3 --timeout=60 --max-jobs=500 --max-time=3600
start_and_track reverb reverb "$ROOT_DIR" "$(log_file reverb)" php backend/artisan reverb:start --host="${REVERB_SERVER_HOST:-127.0.0.1}" --port="${REVERB_SERVER_PORT:-${REVERB_PORT:-8080}}"
start_and_track scheduler scheduler "$ROOT_DIR" "$(log_file scheduler)" php backend/artisan schedule:work
echo "MEDICORE development services started. Run make status and make health."
