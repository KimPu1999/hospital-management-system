#!/usr/bin/env bash
set -Eeuo pipefail
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
bash "$ROOT_DIR/scripts/stop.sh"
for app in frontend platform-admin patient-portal; do [[ -d "$ROOT_DIR/$app/.next" ]] && rm -rf "$ROOT_DIR/$app/.next"; done
echo "Stopped managed services and removed generated Next.js build output only. Databases, credentials, storage data, and dependencies were preserved."
