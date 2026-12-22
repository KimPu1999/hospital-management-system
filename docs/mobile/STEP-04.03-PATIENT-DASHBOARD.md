# MEDICORE Mobile Patient App — Step 04.03 Dashboard Boundary

## Scope

This step adds the native patient dashboard boundary on top of the Step 04.02
mobile authentication and verified patient-link boundary. It does not create a
second patient database, copy clinical records, or invent dashboard metrics.

## Implemented

- `GET /api/v1/patient/dashboard` now returns typed section states for profile,
  appointments, OPD queue, released records, prescriptions, medication
  reminders, laboratory, radiology, admission, billing, payments,
  notifications and quick actions.
- Financial sections read canonical posted invoices and verified payment
  transactions only. Missing billing authorization is returned as
  `not_authorized` with an explicit reason.
- `GET /patient/hospital-contexts`, `GET /patient/profile/summary` and
  `GET /patient/digital-id` are account/context scoped. Digital ID is returned
  only from active canonical `patient_digital_card_issuances` rows.
- `GET/PUT /patient/dashboard/preferences` stores only dashboard layout
  preferences in `patient_dashboard_preferences`; it does not store clinical
  data.
- The Flutter dashboard parses section states and shows separate available,
  empty, not-authorized, not-enabled and temporarily-unavailable messages.
  Context switching clears the old dashboard future before requesting the new
  tenant context.

## Verification

| Check | Result |
|---|---|
| PHP controller/routes lint | PASS |
| Laravel route registration | PASS; dashboard, context, profile, digital ID and preferences routes resolved |
| Feature PHPUnit suite | PASS — 1 test, 1 assertion |
| `git diff --check` | PASS |
| PostgreSQL migration execution | PASS — pending `0030`, `0032`, `0033` and `0043`–`0049` additive SQL migrations applied and recorded in `medicore_schema_migrations` |
| Live Laravel API response | PASS — `/api/v1/ready` returned HTTP 200 with database and Redis ready |
| Patient portal HTTP smoke test | PASS — `/`, `/login`, `/dashboard`, `/profile` and `/appointments` returned HTTP 200 after generated-cache rebuild |
| Flutter/Dart analyze and build | NOT RUN — Flutter and Dart SDKs are not installed in this environment |
| Redis/Reverb realtime evidence | NOT VERIFIED — no connected runtime was available |

## Release decision

NO-GO for production release. The local database and HTTP smoke paths are now
working, but Flutter build/device verification, real patient authorization,
hospital context, billing data, push/realtime delivery and device isolation
still require verification with authorized test accounts. No real patient,
billing, payment, OTP, push or realtime result is claimed here.
