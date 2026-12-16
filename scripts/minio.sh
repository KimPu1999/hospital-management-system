#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env

MINIO_STATE_DIR="$STATE_DIR/minio"
MINIO_DATA_DIR="$MINIO_STATE_DIR/data"
MINIO_LOG="$LOG_DIR/minio.log"
MINIO_PID="$MINIO_STATE_DIR/minio.pid"
MINIO_API_PORT="${MINIO_API_PORT:-9000}"
MINIO_CONSOLE_PORT="${MINIO_CONSOLE_PORT:-9001}"
mkdir -p "$MINIO_DATA_DIR"

owner_for_port() { port_owner "$1"; }
is_owned() {
  local pid="$1" command cwd
  command="$(process_command "$pid")"; cwd="$(process_cwd "$pid")"
  [[ "$command" == *"minio server"* && "$command" == *"--console-address 127.0.0.1:${MINIO_CONSOLE_PORT}"* && "$cwd" == "$ROOT_DIR" ]]
}

case "${1:-status}" in
  status)
    api_owner="$(owner_for_port "$MINIO_API_PORT")"; console_owner="$(owner_for_port "$MINIO_CONSOLE_PORT")"
    if [[ -n "$api_owner" && -n "$console_owner" && "$api_owner" == "$console_owner" ]] && is_owned "$api_owner"; then echo "UP minio (PID $api_owner) API=$MINIO_API_PORT console=$MINIO_CONSOLE_PORT"; else echo "DOWN minio API=$MINIO_API_PORT console=$MINIO_CONSOLE_PORT"; exit 1; fi
    ;;
  start)
    command -v minio >/dev/null 2>&1 || { echo "ERROR: minio is not installed; no untrusted binary was downloaded." >&2; exit 1; }
    [[ -n "${MINIO_ROOT_USER:-}" && -n "${MINIO_ROOT_PASSWORD:-}" ]] || { echo "ERROR: set MINIO_ROOT_USER and MINIO_ROOT_PASSWORD explicitly; existing credentials were not overwritten." >&2; exit 1; }
    api_owner="$(owner_for_port "$MINIO_API_PORT")"; console_owner="$(owner_for_port "$MINIO_CONSOLE_PORT")"
    if [[ -n "$api_owner" || -n "$console_owner" ]]; then
      [[ "$api_owner" == "$console_owner" && -n "$api_owner" ]] && is_owned "$api_owner" && { echo "Reusing MEDICORE MinIO (PID $api_owner)."; exit 0; }
      echo "ERROR: MinIO API or console port is occupied by an unverified process; it was not terminated." >&2; exit 1
    fi
    (cd "$ROOT_DIR" && MINIO_ROOT_USER="$MINIO_ROOT_USER" MINIO_ROOT_PASSWORD="$MINIO_ROOT_PASSWORD" nohup minio server "$MINIO_DATA_DIR" --address "127.0.0.1:${MINIO_API_PORT}" --console-address "127.0.0.1:${MINIO_CONSOLE_PORT}" >>"$MINIO_LOG" 2>&1 & echo $! >"$MINIO_PID")
    sleep 2
    pid="$(cat "$MINIO_PID" 2>/dev/null || true)"
    if [[ -z "$pid" ]] || ! is_owned "$pid"; then echo "ERROR: MinIO failed ownership verification; inspect $MINIO_LOG" >&2; rm -f "$MINIO_PID"; exit 1; fi
    echo "Started MEDICORE MinIO (PID $pid)."
    ;;
  stop)
    pid="$(cat "$MINIO_PID" 2>/dev/null || true)"
    if [[ -n "$pid" ]] && is_owned "$pid"; then kill "$pid" 2>/dev/null || true; echo "Stopped MEDICORE MinIO (PID $pid)."; elif [[ -n "$pid" ]] && kill -0 "$pid" 2>/dev/null; then echo "Refused to stop MinIO PID $pid: ownership verification failed." >&2; exit 1; else echo "No MEDICORE MinIO process is running."; fi
    rm -f "$MINIO_PID"
    ;;
  logs) tail -n "${2:-100}" "$MINIO_LOG" 2>/dev/null || true ;;
  health) curl -fsS --max-time 5 "http://127.0.0.1:${MINIO_API_PORT}/minio/health/live" >/dev/null && echo "PASS minio" || { echo "FAIL minio"; exit 1; } ;;
  *) echo "Usage: $0 {start|stop|status|logs|health}" >&2; exit 2 ;;
esac
