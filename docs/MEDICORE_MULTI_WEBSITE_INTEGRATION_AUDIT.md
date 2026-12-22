# MEDICORE Multi-Website Integration Audit

Audit date: 2026-12-22 (Asia/Yangon)

Repository revision checked: `5002e15` (`main`, aligned with `origin/main` at audit start)

## Executive result

The local MEDICORE stack uses one Laravel API and one configured PostgreSQL/Redis environment for the Hospital Website, Platform Admin, and Patient Portal. The canonical patient identity boundary is active: patient-facing routes require Sanctum authentication, an active verified patient portal link, tenant context, and released records where applicable.

The confirmed Reverb configuration defect was fixed. Laravel Reverb's application configuration was missing the package-required `ping_interval` and `max_message_size` keys, which produced PHP warnings during startup. The configuration now supplies safe local defaults and optional environment overrides. The health script now checks all three websites and the Reverb listener, rather than checking only the Hospital Website.

This remains **NO-GO for production**. The local stack is verified for development connectivity and the tested authorization paths, but Flutter/Dart cannot be built on this machine, the database contains no released clinical or billing data, and several clinical/external integrations are intentionally unavailable.

## Actual dependency graph

```text
Hospital Website :3000 ─┐
Platform Admin   :3001 ─┼─> Laravel API :8000/api/v1 ──> PostgreSQL :5433
Patient Portal   :3002 ─┘                          └──> Redis :6379
Flutter mobile app ───────> same Laravel API          └──> Reverb :8080
```

The browser applications do not connect directly to PostgreSQL. Their local API configuration points to the Laravel API, with browser-host normalization for `localhost`/`127.0.0.1` development access.

## Service verification

The following checks passed in a local-network health run after starting the configured services:

| Service | Result | Evidence |
|---|---|---|
| Laravel health | PASS | `/api/v1/health` responded successfully |
| Laravel readiness | PASS | `/api/v1/ready` responded successfully |
| Hospital Website | PASS | `127.0.0.1:3000` responded successfully |
| Platform Admin | PASS | `127.0.0.1:3001` responded successfully |
| Patient Portal | PASS | `127.0.0.1:3002` responded successfully |
| Laravel Reverb | PASS | Reverb listener returned an HTTP response on `127.0.0.1:8080` |
| PostgreSQL | PASS | `pg_isready` accepted connections on `127.0.0.1:5433` |
| Redis | PASS | Redis `PING` succeeded |
| Laravel Redis | PASS | temporary Laravel Redis read/write check succeeded |

`bash scripts/health.sh` now covers the API, readiness, all three websites, Reverb, PostgreSQL, Redis, and Laravel Redis.

## Authentication, identity and tenant boundaries

- Sanctum is the common authentication boundary for browser and mobile API requests.
- Patient routes are protected by `auth:sanctum` and `revoked.session`; tenant staff routes additionally require `tenant.context`.
- Patient identity resolution is server-side through `PatientPortalScope`; the account must have an active portal account and an active link with `verification_status=verified`.
- The recovery/provisioning path is restricted to the explicitly designated synthetic development patient and does not automatically verify real accounts.
- Patient controllers scope queries to the resolved tenant and patient IDs and require released records for patient-facing clinical data.
- Platform routes require the platform-administrator role; a normal patient identity is not sufficient for Platform Admin access.
- The prior audit verified the synthetic patient authorized smoke path and a non-patient denial path. No authentication bypass or middleware disablement was added in this audit.

## Database evidence

Only aggregate counts were queried from the configured local database:

| Entity | Count |
|---|---:|
| users | 19 |
| patients | 1 |
| patient portal accounts | 1 |
| active verified patient links | 1 |
| appointments | 0 |
| prescriptions | 0 |
| patient invoices | 0 |
| payment transactions | 0 |
| inpatient encounters | 0 |
| inpatient beds | 0 |
| released clinical records | 0 |

The empty patient/IPD/billing views therefore reflect the actual PostgreSQL state. No clinical, financial, or patient mock data was inserted.

## Implemented changes

### `backend/config/reverb.php`

Added the Reverb application settings required by the installed Laravel Reverb package:

- `ping_interval`
- `activity_timeout`
- `max_message_size`
- optional `max_connections`

Values use safe local defaults and can be overridden with `REVERB_APP_*` environment variables. Existing non-empty Reverb credentials are not replaced.

### `scripts/health.sh`

Expanded the health gate to check:

- Platform Admin website
- Patient Portal website
- Reverb listener

The Reverb check accepts a valid HTTP response from the WebSocket server, including its expected `404 Not found` response for the root HTTP path; a connection failure still fails the health gate.

## Automated verification

- `bash scripts/health.sh`: **PASS** for API, readiness, Hospital, Platform, Patient, Reverb, PostgreSQL, Redis, and Laravel Redis in the verified local-network run.
- `bash scripts/test.sh`: **PASS** — PHPUnit `1 test / 1 assertion`; all three Next.js TypeScript checks completed successfully.
- `php -l backend/config/reverb.php`: **PASS**.
- `php backend/artisan config:clear`: **PASS**.
- `git diff --check`: **PASS**.
- Flutter/Dart analyzer, tests, builds, and device flows: **BLOCKED** — Flutter/Dart SDK is not installed on this machine.

The test suite currently has only one backend PHPUnit test and no isolated test database. Full mutation/integration testing against production-like data was not run because it would risk changing the existing development database.

## Remaining blockers and honest limits

1. Install Flutter/Dart and run mobile analyzer, unit tests, Android/iOS builds, and device-flow checks.
2. Create authorized hospital workflows for real development test fixtures if clinical owners want populated dashboards; do not seed synthetic clinical records merely to make screens look complete.
3. Complete and verify external storage, email, push, payment, EMR/LIMS/PACS, backup/restore, and malware-scanning integrations in isolated environments.
4. Add broader authorization, tenant-isolation, guardian, concurrency, browser regression, and API integration tests using a separate test database.
5. Review npm dependency advisories with network access and a controlled upgrade plan; no `npm audit fix --force` was run.

## Local access

```sh
make setup
make dev
bash scripts/health.sh
```

Open:

- Patient Portal: `http://127.0.0.1:3002/login`
- Hospital Website: `http://127.0.0.1:3000`
- Platform Admin: `http://127.0.0.1:3001`

Use the explicitly configured local synthetic account. If the application key was rotated, clear old browser cookies and sign in again. Patient pages will remain empty until authorized services publish released records; that is expected and privacy-preserving.

Final decision: **GO for the verified local development connectivity/authentication paths; NO-GO for production deployment.**
