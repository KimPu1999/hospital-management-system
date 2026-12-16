#!/usr/bin/env bash
set -Eeuo pipefail
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
command -v docker >/dev/null 2>&1 || { echo "Docker is optional and is not installed." >&2; exit 1; }
[[ -f "$ROOT_DIR/docker-compose.yml" || -f "$ROOT_DIR/compose.yml" ]] || { echo "No Docker Compose file exists; native development remains the supported mode." >&2; exit 1; }
case "${1:-}" in up) exec docker compose up -d;; down) exec docker compose down;; *) echo "Usage: $0 {up|down}" >&2; exit 2;; esac
