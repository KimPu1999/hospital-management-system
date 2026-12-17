#!/usr/bin/env bash
set -Eeuo pipefail
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env
umask 077

env_value(){
  local key="$1" file value
  for file in "$ROOT_DIR/backend/.env" "$ROOT_DIR/.env"; do
    [[ -f "$file" ]] || continue
    value="$(awk -F= -v wanted="$key" '$1==wanted {print substr($0,index($0,"=")+1); exit}' "$file")"
    [[ -n "$value" ]] && { printf '%s' "$value"; return 0; }
  done
  return 1
}

db_host="${DB_HOST:-$(env_value DB_HOST || printf '127.0.0.1')}"
db_port="${DB_PORT:-$(env_value DB_PORT || printf '5433')}"
db_name="${DB_DATABASE:-$(env_value DB_DATABASE || true)}"
db_user="${DB_USERNAME:-$(env_value DB_USERNAME || true)}"
db_password="${DB_PASSWORD:-$(env_value DB_PASSWORD || true)}"
[[ -n "$db_name" && -n "$db_user" ]] || { echo "ERROR: DB_DATABASE and DB_USERNAME are required in backend/.env." >&2; exit 1; }
command -v psql >/dev/null 2>&1 || { echo "ERROR: psql is unavailable." >&2; exit 1; }

server_major="$(PGPASSWORD="$db_password" psql -h "$db_host" -p "$db_port" -U "$db_user" -d "$db_name" -Atc 'SHOW server_version;' | sed 's/[^0-9].*//')"
[[ "$server_major" =~ ^[0-9]+$ ]] || { echo "ERROR: unable to determine PostgreSQL server version." >&2; exit 1; }

dump_candidates=()
command -v pg_dump >/dev/null 2>&1 && dump_candidates+=("$(command -v pg_dump)")
for candidate in /Applications/Postgres.app/Contents/Versions/*/bin/pg_dump /usr/local/opt/postgresql@${server_major}/bin/pg_dump /opt/homebrew/opt/postgresql@${server_major}/bin/pg_dump; do
  [[ -x "$candidate" ]] && dump_candidates+=("$candidate")
done
pg_dump_bin=""
for candidate in "${dump_candidates[@]}"; do
  client_major="$("$candidate" --version | sed -E 's/.* ([0-9]+)\..*/\1/')"
  if [[ "$client_major" == "$server_major" ]]; then pg_dump_bin="$candidate"; break; fi
done
[[ -n "$pg_dump_bin" ]] || { echo "ERROR: no pg_dump matching PostgreSQL server major $server_major was found; install/use a compatible client." >&2; exit 1; }
restore_bin="${pg_dump_bin%/pg_dump}/pg_restore"
[[ -x "$restore_bin" ]] || restore_bin="$(command -v pg_restore || true)"
[[ -x "$restore_bin" ]] || { echo "ERROR: pg_restore matching pg_dump is unavailable." >&2; exit 1; }

mkdir -p "$ROOT_DIR/.medicore-dev/backups"
out="$ROOT_DIR/.medicore-dev/backups/medicore_$(date +%Y%m%d_%H%M%S).dump"
PGPASSWORD="$db_password" "$pg_dump_bin" --format=custom --no-owner --no-privileges -h "$db_host" -p "$db_port" -U "$db_user" -d "$db_name" -f "$out"
"$restore_bin" -l "$out" >/dev/null
echo "Created and integrity-checked database backup: $out"
