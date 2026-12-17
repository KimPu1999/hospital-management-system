# Phase 03 Migration Recovery Report

The project uses numbered SQL foundation files and a custom `medicore_schema_migrations` ledger with 29 applied entries through `0029`. Laravel’s default `migrations` table is not the project migration mechanism.

Files `0030` background processing, `0031` private storage, and `0032` security hardening are present but not in the custom ledger. They were not applied because no isolated clone was available for testing all DDL and rollback/forward-fix behavior. No destructive migration was run.

`scripts/backup.sh` was repaired to select a PostgreSQL client matching the live server major version.
