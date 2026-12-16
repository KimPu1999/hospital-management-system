#!/usr/bin/env bash
set -u
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
STATE_DIR="$ROOT_DIR/.medicore-dev"
LOG_DIR="$STATE_DIR/logs"
ENV_FILE="${MEDICORE_ENV_FILE:-$ROOT_DIR/.env}"
mkdir -p "$LOG_DIR"
load_env() {
  if [[ -f "$ENV_FILE" ]]; then set -a; source "$ENV_FILE"; set +a; fi
  API_PORT="${MEDICORE_API_PORT:-${API_PORT:-8000}}"; HOSPITAL_PORT="${MEDICORE_HOSPITAL_PORT:-${HOSPITAL_PORT:-3000}}"; PLATFORM_PORT="${MEDICORE_PLATFORM_PORT:-${PLATFORM_PORT:-3001}}"; PATIENT_PORT="${MEDICORE_PATIENT_PORT:-${PATIENT_PORT:-3002}}"
  DB_HOST="${DB_HOST:-127.0.0.1}"; DB_PORT="${DB_PORT:-5433}"; REDIS_HOST="${REDIS_HOST:-127.0.0.1}"; REDIS_PORT="${REDIS_PORT:-6379}"
}
pid_file(){ echo "$STATE_DIR/$1.pid"; }
log_file(){ echo "$LOG_DIR/$1.log"; }
port_owner(){ command -v lsof >/dev/null 2>&1 && lsof -nP -iTCP:"$1" -sTCP:LISTEN -t 2>/dev/null | head -1 || true; }
require_free_port(){ local owner; owner="$(port_owner "$2")"; [[ -z "$owner" ]] && return 0; echo "ERROR: $1 port $2 is occupied by PID $owner; change MEDICORE_*_PORT or stop it yourself." >&2; return 1; }
start_managed(){ local name="$1" cwd="$2" logfile="$3"; shift 3; local pf; pf="$(pid_file "$name")"; if [[ -f "$pf" ]] && kill -0 "$(cat "$pf" 2>/dev/null)" 2>/dev/null; then echo "$name already running (PID $(cat "$pf"))"; return 0; fi; rm -f "$pf"; (cd "$cwd" && nohup "$@" >>"$logfile" 2>&1 & echo $! >"$pf"); sleep 1; local pid; pid="$(cat "$pf" 2>/dev/null || true)"; if [[ -z "$pid" ]] || ! kill -0 "$pid" 2>/dev/null; then echo "ERROR: $name failed; inspect $logfile" >&2; return 1; fi; echo "$name started (PID $pid)"; }
