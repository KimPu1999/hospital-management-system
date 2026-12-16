#!/usr/bin/env bash
set -u
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env
command -v pg_isready >/dev/null 2>&1 || { echo "BLOCKED: pg_isready is unavailable." >&2; exit 1; }
pg_isready -h "$DB_HOST" -p "$DB_PORT" && echo "PostgreSQL ready at $DB_HOST:$DB_PORT"
