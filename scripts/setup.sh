#!/usr/bin/env bash
set -u
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"; cd "$ROOT_DIR"
if [[ ! -f .env ]]; then cp .env.example .env; echo "Created .env from .env.example; existing credentials were not overwritten."; else echo "Using existing .env; it was not overwritten."; fi
if [[ ! -f backend/.env ]]; then
  cp .env backend/.env
  echo "Created backend/.env from the existing root .env; existing credentials were not overwritten."
else
  echo "Using existing backend/.env; it was not overwritten."
fi
for app in frontend platform-admin patient-portal; do
  if [[ -f "$app/.env.example" && ! -f "$app/.env.local" ]]; then cp "$app/.env.example" "$app/.env.local"; echo "Created $app/.env.local from its example."; fi
done

# Reverb must have a local application key and secret before the websocket
# server can authenticate a client. Generate these only for local/testing
# dotenv files and only when the existing value is blank; valid credentials
# are never replaced and no generated secret is committed to the repository.
set_env_value() {
  local file="$1" key="$2" value="$3" tmp
  tmp="${file}.tmp.$$"
  awk -v key="$key" -v value="$value" '
    BEGIN { updated = 0 }
    index($0, key "=") == 1 { print key "=" value; updated = 1; next }
    { print }
    END { if (!updated) print key "=" value }
  ' "$file" > "$tmp" && mv "$tmp" "$file"
}

app_env="$(sed -n 's/^APP_ENV=//p' .env | head -1)"
if [[ "$app_env" == local || "$app_env" == testing ]]; then
  reverb_key="$(sed -n 's/^REVERB_APP_KEY=//p' .env | head -1)"
  reverb_secret="$(sed -n 's/^REVERB_APP_SECRET=//p' .env | head -1)"
  [[ -n "$reverb_key" ]] || reverb_key="medicore-$(openssl rand -hex 16)"
  [[ -n "$reverb_secret" ]] || reverb_secret="$(openssl rand -hex 32)"

  for file in .env backend/.env; do
    [[ -f "$file" ]] || continue
    current_key="$(sed -n 's/^REVERB_APP_KEY=//p' "$file" | head -1)"
    current_secret="$(sed -n 's/^REVERB_APP_SECRET=//p' "$file" | head -1)"
    [[ -n "$current_key" ]] || set_env_value "$file" REVERB_APP_KEY "$reverb_key"
    [[ -n "$current_secret" ]] || set_env_value "$file" REVERB_APP_SECRET "$reverb_secret"
  done

  for app in frontend platform-admin patient-portal; do
    file="$app/.env.local"
    [[ -f "$file" ]] || continue
    current_key="$(sed -n 's/^NEXT_PUBLIC_REVERB_APP_KEY=//p' "$file" | head -1)"
    [[ -n "$current_key" ]] || set_env_value "$file" NEXT_PUBLIC_REVERB_APP_KEY "$reverb_key"
  done
fi

missing=(); for key in APP_NAME APP_ENV DB_HOST DB_PORT DB_DATABASE DB_USERNAME REDIS_HOST REDIS_PORT FRONTEND_URL; do grep -Eq "^${key}=.+" .env || missing+=("$key"); done
if (( ${#missing[@]} )); then echo "ERROR: missing .env values: ${missing[*]}" >&2; exit 1; fi
bash "$ROOT_DIR/scripts/install.sh"
echo "Setup validated. PostgreSQL: ${DB_HOST:-127.0.0.1}:${DB_PORT:-5433}; Redis: ${REDIS_HOST:-127.0.0.1}:${REDIS_PORT:-6379}."
