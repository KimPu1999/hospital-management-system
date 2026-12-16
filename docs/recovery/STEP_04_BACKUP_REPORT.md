# MEDICORE Recovery Step 04 — Backup Report

Status: PASS.

Before schema apply, a PostgreSQL custom-format backup was created and verified with the PostgreSQL 18.7 `pg_restore --list` command.

Backup location:

`/private/tmp/medicore-recovery-backups/medicore_db_step04_20261216_190046_ED66E64A-165C-42A8-97EA-69CD779D16F8.dump`

The backup is outside the repository, was not overwritten, and contains no credentials in this report. The first backup attempt was rejected because the Homebrew `pg_dump` 16.16 client did not match the PostgreSQL 18.7 server; a matching Postgres.app client then produced the verified 909-byte custom archive.

No restore was performed.

