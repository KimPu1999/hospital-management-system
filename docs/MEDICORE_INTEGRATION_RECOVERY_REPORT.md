# MEDICORE Integration Recovery Report

Audit date: 2026-12-22 (Asia/Yangon)

Repository revision: `5002e15` on `main`

## Recovery decision

The confirmed local integration blockers found during recovery were repaired:

1. Running Next.js development processes could be reused after `scripts/dev.sh` deleted their active `.next` output. This produced missing webpack chunks, missing manifests, React Client Manifest errors and `__webpack_modules__[moduleId] is not a function` failures.
2. The health gate checked only one website and did not tolerate the first compilation window of a clean Next.js process.
3. Laravel Reverb's installed package expected application settings that were absent from `backend/config/reverb.php`.

After a clean managed restart and warm-up, the three websites and the shared Laravel stack returned successful responses. No database reset, production account verification, authentication bypass or mock clinical data insertion was performed.

Production decision: **NO-GO**. Local integration recovery is verified for the tested paths, but the full clinical/payment workflow and Flutter verification remain blocked by missing test fixtures/tooling and unavailable external services.

## Root causes and repairs

### Next.js stale-output corruption — FIXED

Observed historical errors in the managed logs included:

- Patient Portal: `Cannot find module './571.js'` and missing server route chunks.
- Platform Admin: missing `SegmentViewNode` in the React Client Manifest and `__webpack_modules__[moduleId] is not a function`.
- Hospital Website: missing `.next/routes-manifest.json` and server page files after the cache directory was removed while the process was still serving requests.

The cause was the startup sequence in `scripts/dev.sh`: it removed each app's `.next` directory before checking whether that app's Next process was already running, while the later port check intentionally reused an existing process. That left a running server with an incomplete build directory.

Repair in `scripts/dev.sh`:

- Detect an existing verified MEDICORE process by PID/port and service ownership.
- Preserve that app's active `.next` directory when the process is already running.
- Continue clearing generated output only for an app that is not running, before a clean start.

The affected services were then stopped and restarted together. Warmed page checks returned:

| Page | Result |
|---|---:|
| Hospital Website `/` | 200 |
| Hospital Website `/dashboard` | 200 |
| Platform Admin `/workspace` | 200 |
| Patient Portal `/login` | 200 |
| Patient Portal `/dashboard` | 200 |

The old error lines remain in append-only development log files as historical evidence; the post-restart requests above completed successfully.

### Health gate coverage — FIXED

`scripts/health.sh` now checks:

- Laravel `/api/v1/health`
- Laravel `/api/v1/ready`
- Hospital Website
- Platform Admin
- Patient Portal
- Reverb listener
- PostgreSQL readiness
- Redis PING
- Laravel Redis read/write

Website checks retry for a short bounded compilation window, so a clean Next.js startup is not reported as a false failure while the first route is compiling.

### Laravel Reverb configuration — FIXED

`backend/config/reverb.php` now supplies the package-required `ping_interval`, `activity_timeout`, and `max_message_size` values, plus an optional `max_connections` override. Safe local defaults are used unless `REVERB_APP_*` environment variables are configured.

## Connection matrix

| Component | Local endpoint/configuration | Result |
|---|---|---|
| Hospital Website | `127.0.0.1:3000` → Laravel API | PASS after clean restart |
| Platform Admin | `127.0.0.1:3001` → Laravel API | PASS after clean restart |
| Patient Portal | `127.0.0.1:3002` → Laravel API | PASS after clean restart |
| Laravel API | `127.0.0.1:8000/api/v1` | PASS |
| PostgreSQL | `127.0.0.1:5433/medicore_db` | PASS |
| Redis | `127.0.0.1:6379` | PASS |
| Laravel Reverb | `127.0.0.1:8080` | PASS in the managed health run |
| Flutter mobile app | Shared `medicore_core` API boundary | Source verified; runtime blocked |

All three web applications use the configured Laravel API rather than direct PostgreSQL access.

## API and security smoke results

Read-only API checks against the shared Laravel service returned:

| Check | Result |
|---|---:|
| `/api/v1/health` | 200 |
| `/api/v1/ready` | 200 |
| `/api/v1/patient-portal/health` | 200 |
| Unauthenticated `/api/v1/patient-portal/me` | 401, expected |
| Unauthenticated `/api/v1/platform/dashboard/overview` | 401, expected |
| Unauthenticated `/api/v1/workspace/overview` | 401, expected |
| CORS preflight from ports 3000, 3001, 3002 | 204 for each origin |

The patient identity boundary remains server-side. `PatientPortalScope` requires an active portal account and an active verified canonical patient link. The identity recovery screen does not approve or verify a medical identity; it submits an authorized review request where the server permits it. The original synthetic development identity repair remains in the current branch and was not weakened during this recovery.

## Database and identity state

Aggregate local PostgreSQL evidence from the previous integration audit remains:

- users: 19
- patients: 1
- active patient portal accounts: 1
- active verified canonical links: 1
- appointments: 0
- prescriptions: 0
- patient invoices: 0
- payment transactions: 0
- inpatient encounters: 0
- inpatient beds: 0
- released clinical records: 0

The empty patient dashboard/IPD/billing views are therefore truthful empty states. The recovery did not create clinical, financial, appointment, prescription, laboratory, radiology or payment rows.

## Files changed in this recovery

- `scripts/dev.sh` — prevents active Next.js cache deletion.
- `scripts/health.sh` — checks all websites/Reverb and retries initial compilation.
- `backend/config/reverb.php` — completes Reverb application configuration.
- `docs/MEDICORE_INTEGRATION_RECOVERY_REPORT.md` — this report.

Existing generated test metadata files (`backend/.phpunit.result.cache` and the three `tsconfig.tsbuildinfo` files) were touched by local test execution; they are not functional integration changes.

## Automated verification

- Managed restart: **PASS**.
- Warmed web page checks: **PASS**, all five listed pages returned 200.
- `bash scripts/health.sh`: **PASS** for API, readiness, all three websites, Reverb, PostgreSQL, Redis and Laravel Redis.
- `bash scripts/test.sh`: **PASS** — PHPUnit 1 test / 1 assertion; all three Next.js typechecks completed successfully.
- PHP syntax check for `backend/config/reverb.php`: **PASS**.
- `git diff --check`: **PASS**.
- Flutter analyzer/tests/builds: **BLOCKED** — Flutter/Dart SDK is not installed.
- Browser console screenshots: **BLOCKED** — the in-app browser control runtime was not exposed in this execution environment; HTTP responses and server logs were used instead. No screenshot is claimed.

## End-to-end workflow status

The requested full write workflow was not executed against the existing development database. Registering hospitals, branches, doctors, patients, appointments, prescriptions, invoices and payments would mutate shared development data, while this repository does not currently provide a separate isolated integration database/fixture harness for that workflow. The following remain **BLOCKED**, not falsely marked passed:

- platform hospital registration/activation persistence workflow;
- hospital administrator assignment and branch switching with two isolated hospitals;
- appointment booking through consultation, release and billing;
- sandbox payment and receipt generation;
- guardian authorization and multi-hospital adversarial test matrix;
- Flutter static analysis, builds and device flows;
- external email, push, private object storage, payment, EMR/LIMS/PACS and backup/restore verification.

## Startup instructions

```sh
make setup
make dev
bash scripts/health.sh
```

Open:

- Patient Portal: `http://127.0.0.1:3002/login`
- Hospital Website: `http://127.0.0.1:3000`
- Platform Admin: `http://127.0.0.1:3001`

If a browser still displays an old chunk error, stop the managed stack and start it again so the updated startup guard performs a clean restart for non-running apps. Do not delete `.next` while a Next.js process is serving traffic.

Final status: **integration recovery fixed the confirmed local runtime blockers; production approval remains NO-GO until the documented blockers are independently verified.**
