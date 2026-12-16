#!/usr/bin/env bash
set -euo pipefail

repo_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$repo_root"
test -f .env || { echo "ERROR: root .env is required" >&2; exit 1; }
command -v psql >/dev/null || { echo "ERROR: psql is required" >&2; exit 1; }

set -a
source .env
set +a
export PGPASSWORD="${DB_PASSWORD:-}"
psql_args=(-X -h "${DB_HOST:-127.0.0.1}" -p "${DB_PORT:-5433}" -U "${DB_USERNAME}" -d "${DB_DATABASE}")
out="docs/recovery"
mkdir -p "$out"

{
  echo "# MEDICORE Step 04 — Actual Table Inventory"
  echo
  echo "Generated from PostgreSQL catalog for database \`${DB_DATABASE}\` on $(date '+%Y-%m-%d %H:%M:%S %z')."
  echo
  echo "This is an actual catalog export; it does not include row contents."
  echo
  echo '| table_name | table_type |'
  echo '|---|---|'
  psql "${psql_args[@]}" -At -F '|' -c "SELECT table_name, table_type FROM information_schema.tables WHERE table_schema='public' ORDER BY table_name;" | sed 's/^/| /; s/$/ |/'
} > "$out/STEP_04_TABLE_INVENTORY.md"

{
  echo "# MEDICORE Step 04 — Actual Data Dictionary"
  echo
  echo "Generated from \`information_schema.columns\`; no patient or credential values are included."
  echo
  echo '| table_name | ordinal_position | column_name | data_type | udt_name | is_nullable | column_default |'
  echo '|---|---:|---|---|---|---|---|'
  psql "${psql_args[@]}" -At -F '|' -c "SELECT table_name, ordinal_position, column_name, data_type, udt_name, is_nullable, coalesce(column_default, '') FROM information_schema.columns WHERE table_schema='public' ORDER BY table_name, ordinal_position;" | sed 's/^/| /; s/$/ |/'
} > "$out/STEP_04_DATA_DICTIONARY.md"

echo "Generated $out/STEP_04_TABLE_INVENTORY.md"
echo "Generated $out/STEP_04_DATA_DICTIONARY.md"
