#!/usr/bin/env bash
set -Eeuo pipefail
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env
[[ -n "${BACKUP_FILE:-}" && -f "$BACKUP_FILE" ]] || { echo "ERROR: set BACKUP_FILE to an existing custom-format dump." >&2; exit 1; }
[[ "${CONFIRM_RESTORE:-}" == YES ]] || { echo "ERROR: restore is destructive. Set CONFIRM_RESTORE=YES explicitly." >&2; exit 1; }
[[ "${APP_ENV:-local}" == local || "${APP_ENV:-local}" == development ]] || { echo "ERROR: restore is allowed only for local/development environments." >&2; exit 1; }
command -v pg_restore >/dev/null 2>&1 || { echo "ERROR: pg_restore is unavailable." >&2; exit 1; }
PGPASSWORD="${DB_PASSWORD:-}" pg_restore --no-owner --no-privileges -h "$DB_HOST" -p "$DB_PORT" -U "${DB_USERNAME:-}" -d "${DB_DATABASE:-}" "$BACKUP_FILE"
