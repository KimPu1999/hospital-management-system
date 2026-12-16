#!/usr/bin/env bash
set -Eeuo pipefail
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env
command -v pg_dump >/dev/null 2>&1 || { echo "ERROR: pg_dump is unavailable." >&2; exit 1; }
mkdir -p "$ROOT_DIR/.medicore-dev/backups"
out="$ROOT_DIR/.medicore-dev/backups/medicore_$(date +%Y%m%d_%H%M%S).dump"
PGPASSWORD="${DB_PASSWORD:-}" pg_dump --format=custom --no-owner --no-privileges -h "$DB_HOST" -p "$DB_PORT" -U "${DB_USERNAME:-}" -d "${DB_DATABASE:-}" -f "$out"
echo "Created database backup: $out"
