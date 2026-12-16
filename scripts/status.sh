#!/usr/bin/env bash
set -u
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env
for name in redis api hospital platform patient queue reverb scheduler; do
  pf="$(pid_file "$name")"; pid="$(pid_file_pid "$name")"
  if pid_matches_service "$name" "$pid"; then
    port="$(service_port "$name")"; if [[ -n "$port" ]]; then echo "UP   $name PID $pid port $port"; else echo "UP   $name PID $pid"; fi
  elif [[ -f "$pf" ]] && kill -0 "$pid" 2>/dev/null; then
    echo "WARN $name PID $pid is running but ownership verification failed"
  elif [[ -f "$pf" ]]; then
    echo "DOWN $name (stale PID file)"; rm -f "$pf"
  else
    port="$(service_port "$name")"
    if [[ -n "$port" ]] && owner="$(port_owner "$port")" && [[ -n "$owner" ]]; then
      if pid_matches_service "$name" "$owner"; then
        echo "$owner" >"$pf"
        echo "UP   $name PID $owner port $port (adopted verified MEDICORE process)"
      else
        echo "BLOCKED $name port $port is occupied by PID $owner (not verified as MEDICORE)"
      fi
    else
      echo "DOWN $name"
    fi
  fi
done
echo "Ports: api=$API_PORT hospital=$HOSPITAL_PORT platform=$PLATFORM_PORT patient=$PATIENT_PORT db=$DB_HOST:$DB_PORT redis=$REDIS_HOST:$REDIS_PORT"
