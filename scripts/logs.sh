#!/usr/bin/env bash
set -u
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
LOG_DIR="$ROOT_DIR/.medicore-dev/logs"
service="${1:-all}"
if [[ "$service" == "all" ]]; then
  for file in "$LOG_DIR"/*.log; do [[ -f "$file" ]] && { echo "===== $(basename "$file") ====="; tail -n 80 "$file"; }; done
else
  file="$LOG_DIR/$service.log"
  [[ -f "$file" ]] || { echo "No log for managed service: $service" >&2; exit 1; }
  tail -n 120 "$file"
fi
