#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env

# Next dev and next build must never mutate the same .next directory at the
# same time. Detect only verified MEDICORE listeners; unrelated processes are
# left untouched and reported by the normal port checks.
for service in hospital platform patient; do
  port="$(service_port "$service")"
  owner="$(port_owner "$port")"
  if [[ -n "$owner" ]] && pid_matches_service "$service" "$owner"; then
    echo "ERROR: $service is running on port $port (PID $owner). Stop the managed dev stack before make build; concurrent Next build/dev output corrupts .next." >&2
    exit 1
  fi
done

BUILD_LOCK="$STATE_DIR/build.lock"
if ! mkdir "$BUILD_LOCK" 2>/dev/null; then
  echo "ERROR: another MEDICORE frontend build is already running." >&2
  exit 1
fi
trap 'rmdir "$BUILD_LOCK" 2>/dev/null || true' EXIT

for app in frontend platform-admin patient-portal; do
  echo "Building $app..."
  (cd "$ROOT_DIR/$app" && npm run build)
done
