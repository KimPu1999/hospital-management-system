# Phase 12 native startup report

Added `scripts/minio.sh` and Make targets for safe MinIO start, stop, status, logs, and health. It refuses missing credentials, duplicate ports, and unverified process ownership. MinIO startup remains **BLOCKED** until an approved binary is installed.
