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
missing=(); for key in APP_NAME APP_ENV DB_HOST DB_PORT DB_DATABASE DB_USERNAME REDIS_HOST REDIS_PORT FRONTEND_URL; do grep -Eq "^${key}=.+" .env || missing+=("$key"); done
if (( ${#missing[@]} )); then echo "ERROR: missing .env values: ${missing[*]}" >&2; exit 1; fi
if command -v composer >/dev/null 2>&1; then (cd backend && COMPOSER_REPO_PACKAGIST=https://repo.packagist.org composer install --no-interaction --prefer-dist); else echo "WARN: composer unavailable; backend dependencies skipped."; fi
for app in frontend platform-admin patient-portal; do if [[ -f "$app/package.json" ]] && command -v npm >/dev/null 2>&1; then (cd "$app" && npm install); else echo "WARN: skipped $app dependency install."; fi; done
echo "Setup validated. PostgreSQL: ${DB_HOST:-127.0.0.1}:${DB_PORT:-5433}; Redis: ${REDIS_HOST:-127.0.0.1}:${REDIS_PORT:-6379}."
