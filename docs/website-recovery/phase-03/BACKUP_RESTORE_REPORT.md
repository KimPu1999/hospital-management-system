# Phase 03 Backup and Restore Report

The initial PATH `pg_dump` 16 failed against the PostgreSQL 18.7 server due to major-version mismatch. `scripts/backup.sh` was fixed to select a matching client, read backend environment configuration without logging secrets, use restrictive file permissions, and run `pg_restore -l` integrity validation.

`make backup` then created and integrity-checked a custom-format backup under the local private `.medicore-dev/backups/` directory. Full restore into an isolated database was NOT VERIFIED and must precede production claims.
