# MEDICORE Recovery Step 03 — Roles and Permissions Report

Date: 2026-12-16

## Existing role audit

The existing `medicore_user` role is a login role and is not a superuser, does not have `CREATEDB`, and does not have `CREATEROLE`. This is appropriate for application use.

Read-only checks as `medicore_user` returned:

| Privilege | Result |
|---|---|
| Database CONNECT | PASS |
| Database CREATE | PASS |
| `public` schema USAGE | PASS |
| `public` schema CREATE | PASS |

The `public` schema owner is `pg_database_owner`; the application role has the required explicit effective privileges. No grants were changed.

## Database inventory

The existing `medicore_db` database currently contains zero base tables in the public schema. Only the built-in `plpgsql` extension was observed. This report does not implement the Step 04 schema and does not run migrations.

No testing database or separate test role was created because doing so would change server state and is outside this step.

