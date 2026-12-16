#!/usr/bin/env bash
set -u
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env
for name in redis api hospital platform patient queue reverb scheduler; do
  stop_managed_service "$name"
done
