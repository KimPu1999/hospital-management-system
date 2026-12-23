#!/usr/bin/env bash
set -Eeuo pipefail
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env
service="${1:-}"; action="${2:-start}"
case "$service" in backend|api) service=api;; frontend|hospital) service=hospital;; platform) service=platform;; portal|patient) service=patient;; esac
case "$service:$action" in
  redis:start) exec bash "$ROOT_DIR/scripts/redis.sh" start;; redis:stop) exec bash "$ROOT_DIR/scripts/redis.sh" stop;; redis:status) exec bash "$ROOT_DIR/scripts/redis.sh" status;;
  minio:start) exec bash "$ROOT_DIR/scripts/minio.sh" start;; minio:stop) exec bash "$ROOT_DIR/scripts/minio.sh" stop;; minio:status) exec bash "$ROOT_DIR/scripts/minio.sh" status;;
esac
case "$action" in
  stop) stop_managed_service "$service"; exit 0;;
esac
case "$service" in
  api) [[ -f "$ROOT_DIR/backend/vendor/autoload.php" ]] || { echo "ERROR: backend/vendor/autoload.php is missing; run make install." >&2; exit 1; }; require_free_port api "$API_PORT"; start_managed api "$ROOT_DIR" "$(log_file api)" php -S "${API_HOST}:${API_PORT}" -t backend/public;;
  hospital|platform|patient) app="$ROOT_DIR/frontend"; [[ "$service" == platform ]] && app="$ROOT_DIR/platform-admin"; [[ "$service" == patient ]] && app="$ROOT_DIR/patient-portal"; port="$(service_port "$service")"; [[ -x "$app/node_modules/.bin/next" ]] || { echo "ERROR: $app dependencies are missing; run make install." >&2; exit 1; }; require_free_port "$service" "$port"; start_managed "$service" "$app" "$(log_file "$service")" npm run dev -- --hostname 127.0.0.1 -p "$port";;
  queue) [[ -f "$ROOT_DIR/backend/vendor/autoload.php" ]] || { echo "ERROR: Laravel dependencies are missing." >&2; exit 1; }; start_managed queue "$ROOT_DIR" "$(log_file queue)" php backend/artisan queue:work redis --queue=critical-notifications,high,default,notifications,reports,imports,exports,integrations,maintenance --sleep=1 --tries=3 --timeout=60 --max-jobs=500 --max-time=3600;;
  reverb) [[ -f "$ROOT_DIR/backend/vendor/autoload.php" ]] || { echo "ERROR: Laravel dependencies are missing." >&2; exit 1; }; require_free_port reverb "${REVERB_SERVER_PORT:-${REVERB_PORT:-8080}}"; start_managed reverb "$ROOT_DIR" "$(log_file reverb)" php backend/artisan reverb:start --host="${REVERB_SERVER_HOST:-127.0.0.1}" --port="${REVERB_SERVER_PORT:-${REVERB_PORT:-8080}}";;
  scheduler) [[ -f "$ROOT_DIR/backend/vendor/autoload.php" ]] || { echo "ERROR: Laravel dependencies are missing." >&2; exit 1; }; start_managed scheduler "$ROOT_DIR" "$(log_file scheduler)" php backend/artisan schedule:work;;
  *) echo "Usage: $0 {backend|frontend|platform|portal|redis|minio|queue|reverb|scheduler} [start|stop|status]" >&2; exit 2;;
esac
