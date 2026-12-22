# Step 05.12 test results

Date: 2026-12-22. Commands were run from the repository root unless noted.

## Passed

| Command/check | Actual result |
|---|---|
| `bash scripts/doctor.sh` | Completed with `PASS=21`, `BLOCKED=6`, `FAIL=0`; PostgreSQL/Redis and Flutter were unavailable. |
| `bash scripts/verify.sh` | Exit 0. Doctor checks, all three web typechecks, and PHP syntax checks passed. |
| `bash scripts/test.sh` | PHPUnit **3 tests / 12 assertions passed**; all three web typechecks passed. |
| `backend` PHPUnit | PHPUnit 11.5.58, **OK (3 tests, 12 assertions)**. |
| `frontend` production build | Next.js 15.5.31 completed; **96 routes generated**. |
| `platform-admin` production build | Next.js 15.5.31 completed; **26 routes generated**. |
| `patient-portal` production build | Next.js 15.5.31 completed; **71 routes generated**. |
| `php backend/artisan about` | Passed; Laravel 12.77.0, PHP 8.5.6, local environment, debug enabled. |
| PHP lint through `scripts/verify.sh` | Passed for `backend/app` and `backend/routes`. |
| `git diff --check` | Passed. |
| `git status --short` after verification | Clean. |

## Blocked or not run

| Check | Status and evidence |
|---|---|
| `php artisan migrate:status` | **BLOCKED**: PostgreSQL connection to `127.0.0.1:5433` failed. No migration was run. |
| Live API health/readiness | **BLOCKED**: API port 8000 down. |
| Web browser E2E | **BLOCKED**: ports 3000, 3001, and 3002 down. |
| Reverb/private channel handshake | **BLOCKED**: port 8080 down and Redis unavailable. |
| Queue/scheduler/outbox | **BLOCKED**: Redis/API/database unavailable; notification dispatcher remains not configured. |
| PostgreSQL CRUD, identity, tenant isolation, and concurrency | **BLOCKED**: no DB connection. |
| Redis session/cache invalidation | **BLOCKED**: Redis unavailable and `redis-cli` unavailable. |
| Composer advisory audit | **BLOCKED** in the prior security audit because Packagist DNS/network resolution was unavailable. |
| npm advisory audits | **BLOCKED** in the prior security audit because npm registry DNS/network resolution was unavailable. |
| Flutter analyze/test/build | **NOT RUN**: Flutter and Dart are not installed. |
| Payment sandbox/webhooks | **NOT CONFIGURED / NOT RUN**: no approved provider sandbox was available. |
| Backup and isolated restore drill | **NOT RUN**: database/private storage runtime unavailable. |
| Browser accessibility/responsive/performance profile | **NOT RUN**: no running browser target; no latency or Core Web Vitals claim is made. |

## Environment versions observed

- macOS 12.7.6 x86_64
- PHP 8.5.6
- Composer 2.9.8
- Node.js v22.22.3 / npm 10.9.8
- Laravel 12.77.0
- Next.js 15.5.31 in the production builds
- PostgreSQL client 16.16; server unavailable
- Flutter/Dart unavailable

## Interpretation

The passing results establish that the checked source compiles, types, lints, and has a small passing backend test suite. They do not establish production readiness. All integrated data, identity, tenant, realtime, mobile, recovery, and provider assertions remain pending until the services are available in an isolated staging environment.
