# Phase 03 Database Evidence

Date: 2026-12-17

- PostgreSQL client: 16.16; server: PostgreSQL 18.7 (Postgres.app), port 5433, accepting connections.
- Laravel connection: `medicore_db` / `medicore_user`; `SELECT 1` and current database/user passed.
- Schema: public plus pgcrypto/plpgsql; 1,845 base tables, 14,503 columns, 4,245 foreign keys, 1,845 primary keys, 404 unique constraints, 9,658 check constraints and 2,363 indexes.
- Custom SQL ledger: 29 applied entries through `0029_schema_migration_ledger.sql`.
- SQL files `0030`, `0031`, `0032` are present but not recorded in the custom ledger and are not applied wholesale.
- Integrity checks: blank user emails=0, duplicate email groups=0, orphan tenant memberships=0, orphan patient links=0, active bed allocations=0, duplicate active beds=0.
- PostgreSQL 18 custom backup: created and `pg_restore -l` integrity check passed.
- Laravel `migrate:status`: not applicable to SQL foundation; temporary empty Laravel migration table created by `migrate --pretend` was verified empty and removed.
- Initial PATH `pg_dump` 16 backup attempt: blocked by server/client major mismatch. `scripts/backup.sh` was repaired and `make backup` then passed using PostgreSQL 18 tools.
