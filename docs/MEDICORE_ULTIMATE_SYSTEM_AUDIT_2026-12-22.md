# MEDICORE Ultimate System Audit and Recovery

Audit date: 2026-12-22 (Asia/Yangon)

## Executive result

The original patient portal identity failure is fixed and verified for the designated synthetic development patient. The Laravel API now resolves the canonical `patient_portal_accounts` → `patient_account_links` relationship, requires an active verified link, and preserves the 403 denial for an authenticated non-patient account.

The local stack is usable for development, but it is not production-ready. The remaining blockers are real: the development database contains no released clinical or financial records, the Flutter SDK is unavailable, external dependency vulnerability lookup could not reach npm, and several hospital/platform screens remain UI/API foundations rather than completed workflows.

No production patient was verified, no security middleware was bypassed, no mock clinical data was added, and no destructive database reset was run.

## P0/P1 findings

| Priority | Finding | Status | Evidence / action |
|---|---|---|---|
| P0 | Patient portal identity resolution failed for the synthetic account | FIXED AND VERIFIED | Canonical portal account and verified active link are present; 18 authenticated patient endpoints returned 200. |
| P0 | Laravel 500 caused by a stale/malformed `APP_KEY` in the running server process | FIXED AND VERIFIED | API was restarted after the local key repair; health and authenticated endpoints return 200. Existing browser cookies must be renewed after key rotation. |
| P1 | Realtime credentials were blank while Reverb could still start | FIXED IN LOCAL SETUP | `scripts/setup.sh` now generates local-only Reverb credentials when blank; `scripts/dev.sh` fails fast instead of starting a silently unusable realtime service. A valid WebSocket upgrade returned `101 Switching Protocols`. |
| P1 | No clinical/billing rows exist for the synthetic patient | NOT A BUG / DATA BLOCKER | PostgreSQL counts are zero for appointments, releases, prescriptions, laboratory, radiology, admissions, invoices and payments. The UI correctly shows empty authorized states. |
| P1 | Flutter/Dart SDK is unavailable | BLOCKED | `flutter` and `dart` are not installed, so mobile analysis/build/device verification cannot be claimed. |
| P1 | Production workflow completeness is not established | NO-GO | Multiple screens are explicit foundations or report that a connected service is required; external EMR/LIMS/PACS/payment/mail/push services were not available for verification. |

## Original identity root cause

The error originated from `App\Services\PatientPortalScope::resolve()` and the corresponding patient controllers. The user had a valid user account and a legacy `patient_portal_links` row, but the canonical `patient_portal_accounts` and `patient_account_links` records required by the current authorization boundary were absent. Resolution therefore returned `null` and the API correctly returned `PATIENT_PORTAL_FORBIDDEN`.

The current boundary is intentionally strict:

1. The authenticated user must have an active `patient_portal_accounts` row in the requested tenant.
2. The account must have at least one `patient_account_links` row with `verification_status=verified` and `is_active=true`.
3. All downstream patient queries use the resolved tenant and patient IDs.
4. Legacy links are retained only as a local seeder recovery bridge; they are not accepted as runtime authorization proof.

The idempotent local command `medicore:provision-dev-accounts` repairs only the explicitly named synthetic development patient and refuses non-local environments unless explicitly forced. It does not change an existing password or auto-verify an unknown real account.

## Database and identity evidence

- PostgreSQL: `127.0.0.1:5433`, database `medicore_db`, local configured role.
- SQL migration ledger: all 45 repository SQL migrations reported `APPLIED` through `0050_phase46_patient_hospital_directory.sql`.
- The project uses `medicore_schema_migrations`, not Laravel's default `migrations` table; `php artisan migrate:status` therefore reports “Migration table not found” and is not the authoritative migration check for this repository.
- Non-sensitive row counts: 19 users, 1 patient, 1 active portal account, 1 active verified canonical link.
- Synthetic patient: active user, active portal account, one verified active canonical link.
- No clinical data was fabricated to make the dashboard look populated.

## Runtime and integration verification

| Check | Result |
|---|---|
| PHP | PASS — 8.5.6 |
| Composer | PASS — 2.9.8; backend lockfile installed |
| Node/npm | PASS — 22.22.3 / 10.9.8 |
| PostgreSQL | PASS — accepting connections on 5433 |
| Redis | PASS — PONG and Laravel temporary cache read/write |
| Laravel API health | PASS — `/api/v1/health` 200 |
| Laravel readiness | PASS — `/api/v1/ready` 200 |
| Hospital website | PASS — port 3000 returned 200 |
| Platform admin | PASS — port 3001 returned 200 |
| Patient portal | PASS — `/dashboard` on port 3002 returned 200 |
| Reverb | PASS — listener on 8080 and WebSocket upgrade 101 |
| Flutter/Dart | BLOCKED — SDK unavailable |
| MinIO/private object storage | NOT VERIFIED — optional local service unavailable |

Authenticated smoke test for the synthetic patient returned `200 OK` for:

`patient-portal/me`, `patient-portal/context`, `patient/dashboard`, `patient/profile/summary`, `patient/contexts`, `patient/queue/active`, `patient/medications/overview`, `patient/prescriptions`, `patient/laboratory/overview`, `patient/radiology/overview`, `patient/admissions/overview`, `patient/billing/summary`, `patient/notifications/unread-count`, `patient/support/summary`, `patient/settings`, `patient/settings/preferences`, `patient/privacy/summary`, and `mobile/auth/me`.

An authenticated non-patient development account received `403 Forbidden` for `patient/dashboard`. Temporary audit tokens were revoked immediately after each smoke test.

## Automated checks

- Backend PHPUnit: **PASS**, 1 test / 1 assertion.
- Hospital frontend typecheck: **PASS**.
- Hospital frontend Vitest: **PASS**, 2 test files / 2 tests.
- Patient portal typecheck: **PASS**.
- Platform admin typecheck: **PASS**.
- SQL migration ledger status: **PASS**, all 45 migrations applied with matching checksums.
- `git diff --check`: **PASS**.
- npm audit: **BLOCKED by registry DNS/network access**. The local install reported package advisories, including high/critical findings; no blind `npm audit fix --force` was run.
- Full backend integration tests against the development database were not run because the repository does not configure a separate test database and the audit must not mutate the existing development database.

## Implemented changes in this audit

- `scripts/setup.sh`
  - Generates local-only `REVERB_APP_KEY` and `REVERB_APP_SECRET` when blank.
  - Propagates only the public Reverb key to the three local Next.js `.env.local` files.
  - Never replaces a non-empty credential and never writes generated secrets to tracked files.
- `scripts/dev.sh`
  - Refuses to start the development stack when Reverb credentials are absent, preventing a false “realtime is running” state.
- Existing canonical patient recovery changes in the current `main` checkout remain in effect across `PatientPortalScope`, patient portal controllers, the development provisioner, routes, recovery UI, and patient portal shell.

## Security and privacy conclusions

- Patient authorization remains server-side and object-scoped.
- Identity recovery does not automatically verify an account.
- Clinical data is filtered to released records in patient-facing boundaries.
- Cross-patient denial was verified with a separate authenticated development user.
- Multi-hospital context is included in the portal scope and query filters.
- Secrets were not included in this report.

## Remaining production blockers

1. Load real, authorized, released records through the hospital clinical workflows and validate the release boundary with clinical owners.
2. Install Flutter/Dart and run analyzer, tests, Android/iOS builds and device-flow checks.
3. Resolve npm advisory findings after network access and dependency review; do not use an uncontrolled force upgrade.
4. Validate private file storage, malware scanning, backup/restore in an isolated database, email, push notifications, payment gateways and external EMR/LIMS/PACS integrations.
5. Replace foundation-only buttons/forms with connected, tested workflows before production approval.
6. Add broader API authorization, tenant-isolation, guardian, concurrency and frontend browser regression coverage using a separate test database.

Final decision: **NO-GO for production; GO for the verified local patient-identity recovery path and the currently tested development API/web stack.**

## Local startup and login

From the repository root:

```sh
make setup
make dev
make health
```

Open:

- Patient Portal: `http://127.0.0.1:3002/login`
- Hospital Website: `http://127.0.0.1:3000`
- Platform Admin: `http://127.0.0.1:3001`

Use the explicitly configured synthetic development account. If the `APP_KEY` was rotated, clear the old site cookies or sign in again; an old encrypted session cannot be reused. The patient dashboard will show empty states until actual authorized clinical services publish records.
