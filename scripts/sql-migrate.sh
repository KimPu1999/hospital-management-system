#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env

command -v psql >/dev/null 2>&1 || { echo "ERROR: psql is required." >&2; exit 1; }
[[ -n "${DB_DATABASE:-}" && -n "${DB_USERNAME:-}" ]] || { echo "ERROR: DB_DATABASE and DB_USERNAME are required." >&2; exit 1; }

MIGRATION_DIR="$ROOT_DIR/backend/database/migrations"
PSQL_ARGS=(-X -v ON_ERROR_STOP=1 -h "${DB_HOST:-127.0.0.1}" -p "${DB_PORT:-5433}" -U "$DB_USERNAME" -d "$DB_DATABASE")
export PGPASSWORD="${DB_PASSWORD:-}"

psql "${PSQL_ARGS[@]}" -Atc "SELECT 1 FROM pg_catalog.pg_class WHERE relname = 'medicore_schema_migrations' AND relkind = 'r'" | grep -qx 1 || {
  echo "ERROR: medicore_schema_migrations is missing; initialize the numbered SQL foundation first." >&2
  exit 1
}

if [[ "${1:-}" == "--status" ]]; then
  while IFS= read -r migration_path; do
    migration_name="$(basename "$migration_path")"
    checksum="$(shasum -a 256 "$migration_path" | awk '{print $1}')"
    recorded_checksum="$(psql "${PSQL_ARGS[@]}" -Atc "SELECT checksum_sha256 FROM medicore_schema_migrations WHERE migration_name = '$migration_name'")"
    if [[ -z "$recorded_checksum" ]]; then
      echo "PENDING $migration_name"
    elif [[ "$recorded_checksum" == "$checksum" ]]; then
      echo "APPLIED $migration_name"
    else
      echo "CHECKSUM-MISMATCH $migration_name" >&2
      exit 1
    fi
  done < <(find "$MIGRATION_DIR" -maxdepth 1 -type f -name '*.sql' -print | sort)
  exit 0
fi

while IFS= read -r migration_path; do
  migration_name="$(basename "$migration_path")"
  checksum="$(shasum -a 256 "$migration_path" | awk '{print $1}')"
  recorded_checksum="$(psql "${PSQL_ARGS[@]}" -Atc "SELECT checksum_sha256 FROM medicore_schema_migrations WHERE migration_name = '$migration_name'")"

  if [[ -n "$recorded_checksum" ]]; then
    [[ "$recorded_checksum" == "$checksum" ]] || { echo "ERROR: checksum mismatch for $migration_name; refusing to continue." >&2; exit 1; }
    continue
  fi

  echo "Applying $migration_name"
  psql "${PSQL_ARGS[@]}" --single-transaction -f "$migration_path"
  psql "${PSQL_ARGS[@]}" -c "INSERT INTO medicore_schema_migrations (migration_name, checksum_sha256) VALUES ('$migration_name', '$checksum')"
done < <(find "$MIGRATION_DIR" -maxdepth 1 -type f -name '*.sql' -print | sort)

echo "SQL foundation migrations are up to date."
