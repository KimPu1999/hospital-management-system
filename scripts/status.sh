#!/usr/bin/env bash
set -u
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env
for name in api hospital platform patient queue reverb scheduler; do
  pf="$(pid_file "$name")"
  if [[ -f "$pf" ]] && kill -0 "$(cat "$pf" 2>/dev/null)" 2>/dev/null; then
    echo "UP   $name PID $(cat "$pf")"
  elif [[ -f "$pf" ]]; then
    echo "DOWN $name (stale PID file)"
  else
    echo "DOWN $name"
  fi
done
echo "Ports: api=$API_PORT hospital=$HOSPITAL_PORT platform=$PLATFORM_PORT patient=$PATIENT_PORT db=$DB_PORT redis=$REDIS_PORT"
