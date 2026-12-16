# Phase 14 backup/restore report

Added PostgreSQL custom-format `make backup`. Restore requires an explicit existing `BACKUP_FILE`, `CONFIRM_RESTORE=YES`, and local/development `APP_ENV`; no automatic restore or destructive DB operation was run.
