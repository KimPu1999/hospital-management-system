#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env

REDIS_STATE_DIR="$STATE_DIR/redis"
REDIS_CONF="$REDIS_STATE_DIR/redis.conf"
REDIS_DATA_DIR="$REDIS_STATE_DIR/data"
REDIS_LOG="$LOG_DIR/redis.log"
REDIS_PID="$REDIS_STATE_DIR/redis.pid"
mkdir -p "$REDIS_DATA_DIR"

write_config() {
  if [[ ! -f "$REDIS_CONF" ]]; then
    cat >"$REDIS_CONF" <<EOF
bind 127.0.0.1 ::1
protected-mode yes
port ${REDIS_PORT}
dir ${REDIS_DATA_DIR}
dbfilename dump.rdb
appendonly no
save 900 1
save 300 10
save 60 10000
timeout 0
tcp-keepalive 60
maxmemory-policy noeviction
loglevel notice
EOF
  fi
}

owner="$(port_owner "$REDIS_PORT")"
case "${1:-status}" in
  status)
    if [[ -n "$owner" ]] && pid_matches_service redis "$owner"; then
      echo "UP redis (PID $owner) ${REDIS_HOST}:${REDIS_PORT}"
    elif [[ -n "$owner" ]]; then
      echo "BLOCKED redis port ${REDIS_PORT} is occupied by PID ${owner} (not MEDICORE-managed)"
      exit 1
    else
      echo "DOWN redis ${REDIS_HOST}:${REDIS_PORT}"
      exit 1
    fi
    ;;
  start)
    command -v redis-server >/dev/null 2>&1 || { echo "ERROR: redis-server is not installed. Install an approved native Redis package, then retry." >&2; exit 1; }
    if [[ -n "$owner" ]]; then
      pid_matches_service redis "$owner" || { echo "ERROR: Redis port ${REDIS_PORT} is occupied by unrelated PID ${owner}; it was not terminated." >&2; exit 1; }
      echo "$owner" >"$REDIS_PID"
      echo "Reusing MEDICORE Redis (PID $owner)."
      exit 0
    fi
    write_config
    (cd "$ROOT_DIR" && nohup redis-server "$REDIS_CONF" --port "$REDIS_PORT" >>"$REDIS_LOG" 2>&1 & echo $! >"$REDIS_PID")
    sleep 1
    owner="$(cat "$REDIS_PID" 2>/dev/null || true)"
    if [[ -z "$owner" ]] || ! pid_matches_service redis "$owner"; then
      echo "ERROR: Redis failed ownership verification; inspect $REDIS_LOG" >&2
      rm -f "$REDIS_PID"
      exit 1
    fi
    echo "Started MEDICORE Redis (PID $owner)."
    ;;
  stop)
    pid="$(cat "$REDIS_PID" 2>/dev/null || true)"
    if [[ -n "$pid" ]] && pid_matches_service redis "$pid"; then
      kill "$pid" 2>/dev/null || true
      echo "Stopped MEDICORE Redis (PID $pid)."
    elif [[ -n "$pid" ]] && kill -0 "$pid" 2>/dev/null; then
      echo "Refused to stop Redis PID $pid: ownership verification failed." >&2
      exit 1
    else
      echo "No MEDICORE Redis process is running."
    fi
    rm -f "$REDIS_PID"
    ;;
  logs) tail -n "${2:-100}" "$REDIS_LOG" 2>/dev/null || true ;;
  *) echo "Usage: $0 {start|stop|status|logs}" >&2; exit 2 ;;
esac
