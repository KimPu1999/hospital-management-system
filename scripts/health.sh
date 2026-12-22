#!/usr/bin/env bash
set -u
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env
failed=0
PHP_BIN="${PHP_BIN:-$(command -v php || true)}"
if [[ -z "$PHP_BIN" || ! -x "$PHP_BIN" ]]; then
  PHP_BIN="$(command -v php || true)"
fi
check_url(){
  local label="$1" url="$2"
  for attempt in {1..8}; do
    if curl -fsS --max-time 5 "$url" >/dev/null 2>&1; then
      echo "PASS $label"
      return 0
    fi
    sleep 1
  done
  echo "FAIL $label ($url)"
  failed=1
}
check_reverb(){
  local host="$1" port="$2" code
  code="$(curl -sS -o /dev/null --max-time 5 -w '%{http_code}' "http://${host}:${port}/" 2>/dev/null || true)"
  if [[ "$code" =~ ^[1-5][0-9][0-9]$ ]]; then echo "PASS reverb"; else echo "FAIL reverb (${host}:${port})"; failed=1; fi
}
check_process(){
  local label="$1" service="$2" pid
  pid="$(pid_file_pid "$service")"
  if [[ -n "$pid" ]] && pid_matches_service "$service" "$pid"; then
    echo "PASS $label"
  else
    echo "FAIL $label (managed process is not running)"
    failed=1
  fi
}
check_url api "http://127.0.0.1:${API_PORT}/api/v1/health"
check_url backend_ready "http://127.0.0.1:${API_PORT}/api/v1/ready"
check_url hospital "http://127.0.0.1:${HOSPITAL_PORT}"
check_url platform "http://127.0.0.1:${PLATFORM_PORT}"
check_url patient "http://127.0.0.1:${PATIENT_PORT}"
check_reverb "${REVERB_SERVER_HOST:-127.0.0.1}" "${REVERB_SERVER_PORT:-${REVERB_PORT:-8080}}"
check_process queue queue
check_process scheduler scheduler
if command -v pg_isready >/dev/null 2>&1; then pg_isready -h "$DB_HOST" -p "$DB_PORT" >/dev/null 2>&1 && echo "PASS postgres" || { echo "FAIL postgres $DB_HOST:$DB_PORT"; failed=1; }; else echo "BLOCKED postgres: pg_isready unavailable"; failed=1; fi
if command -v redis-cli >/dev/null 2>&1; then redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" ping 2>/dev/null | grep -q PONG && echo "PASS redis" || { echo "FAIL redis $REDIS_HOST:$REDIS_PORT"; failed=1; }; else echo "BLOCKED redis: redis-cli unavailable"; failed=1; fi
if [[ ! -x "$PHP_BIN" ]]; then
  echo "BLOCKED laravel_redis: PHP CLI unavailable"; failed=1
elif [[ -f "$ROOT_DIR/backend/vendor/autoload.php" ]]; then
  (cd "$ROOT_DIR/backend" && "$PHP_BIN" artisan medicore:redis-check) && echo "PASS laravel_redis" || { echo "FAIL laravel_redis: Laravel Redis client/configuration/server unavailable"; failed=1; }
else
  echo "BLOCKED laravel_redis: backend/vendor/autoload.php is missing"; failed=1
fi
exit "$failed"
