#!/usr/bin/env bash
set -u
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
STATE_DIR="$ROOT_DIR/.medicore-dev"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env
for pf in "$STATE_DIR"/*.pid; do
  [[ -f "$pf" ]] || continue
  pid="$(cat "$pf" 2>/dev/null || true)"
  name="$(basename "$pf" .pid)"
  command_line="$(ps -p "$pid" -o command= 2>/dev/null || true)"
  expected=''
  case "$name" in
    api) expected="php -S 127.0.0.1:${API_PORT}";;
    hospital) expected="next dev";;
    platform) expected="next dev";;
    patient) expected="next dev";;
    queue) expected="queue:work";;
    reverb) expected="reverb:start";;
    scheduler) expected="schedule:work";;
  esac
  if [[ "$pid" =~ ^[0-9]+$ ]] && kill -0 "$pid" 2>/dev/null && [[ -n "$expected" && "$command_line" == *"$expected"* ]]; then
    kill "$pid" 2>/dev/null || true
    echo "Stopped MEDICORE $name (PID $pid)"
  elif [[ "$pid" =~ ^[0-9]+$ ]] && kill -0 "$pid" 2>/dev/null; then
    echo "Refused to stop PID $pid for $name: command identity did not match MEDICORE; PID file removed."
  else
    echo "Removed stale MEDICORE $name PID file"
  fi
  rm -f "$pf"
done
