# Environment Audit

Date: 2026-12-16

| Check | Result | Evidence |
|---|---|---|
| PHP | PASS | PHP 8.5.6 |
| Node/npm | PASS | Node 22.22.3, npm 10.9.8 |
| Python | PASS | Python 3.11.9 |
| Composer | BLOCKED | Composer 2.9.8; Packagist connection timeout |
| PostgreSQL | BLOCKED | `pg_isready -h 127.0.0.1 -p 5433` returned no response |
| Redis | BLOCKED | `redis-cli` is not installed |
| Flutter/Dart/Docker | NOT INSTALLED | Executables not found |

`npm install` reported 2 audit findings (1 moderate, 1 high) in each admin/portal dependency tree. No `npm audit fix --force` was run because uncontrolled upgrades are not safe for this repository.

Native macOS startup remains supported. PostgreSQL port 5433 is preserved. No credentials were changed.
