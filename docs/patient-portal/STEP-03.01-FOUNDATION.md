# MEDICORE Patient Portal — Step 03.01 Foundation

Captured 2026-12-21 Asia/Yangon. This document records the bounded foundation implementation; it does not claim that unreleased clinical, billing, messaging, or realtime features are complete.

## Audit summary

The repository contains a Next.js patient portal under `patient-portal/`, a Laravel API under `backend/`, canonical patient identity/link tables, stateful Sanctum authentication, Redis session configuration, and Reverb environment conventions. The portal already had login and generic `/patient/*` API boundaries, but lacked a reusable protected shell and the explicit Step 03.01 portal context/preferences contract. Several sidebar destinations were not actual routes.

## Implemented

- Added `GET /api/v1/patient-portal/health` with minimal service status.
- Added authenticated `GET /api/v1/patient-portal/me` with minimal user/account/link state.
- Added authenticated `GET /api/v1/patient-portal/context` derived from active verified patient account links.
- Added authenticated `GET/PATCH /api/v1/patient-portal/preferences` with locale, timezone, theme and notification-settings validation.
- Added reusable `PortalShell` with protected session check, timeout, responsive navigation drawer, language/theme controls, logout, and honest unavailable/error states.
- Added route foundations for profile, family, directory, queue, telemedicine, admissions, records, documents, messages, notifications, support and settings.
- Reused existing patient-scoped collection endpoints for appointments, prescriptions and released laboratory/radiology results.
- Added explicit `en`/`my` and `system`/`light`/`dark` preference state without storing clinical data in browser storage.

## Authorization architecture

Protected portal context endpoints use stateful Sanctum authentication and resolve account/link state from the authenticated user. Clinical collections continue to use verified `patient_portal_links`, tenant scope and released-record filters. Arbitrary browser patient IDs are not used as authorization evidence.

## Verification

- `php -l backend/app/Http/Controllers/Api/PatientPortalController.php`: PASS.
- `php -l backend/routes/api.php`: PASS.
- `cd patient-portal && npm run typecheck`: PASS.
- `cd patient-portal && npm run build`: PASS — 28 routes generated.
- `GET /api/v1/patient-portal/health`: HTTP 200.
- Unauthenticated `GET /api/v1/patient-portal/me`: HTTP 401.
- Browser E2E, screenshots, Redis health, Reverb private-channel authorization and PostgreSQL isolated integration tests: NOT RUN/NOT VERIFIED.

## Startup

```bash
cd backend && php artisan serve --host=127.0.0.1 --port=8000
cd patient-portal && npm run dev
```

The portal uses port 3002 and the existing API base URL from `patient-portal/.env.local` or the environment example. Do not place secrets in `NEXT_PUBLIC_*` variables.

## Remaining blockers / NO-GO

The Step 03.01 full acceptance target remains PARTIAL/NO-GO. Account registration verification, guardian/dependent authorization, consent restrictions, complete profile/preferences persistence, service-specific authorization policies, Redis/Reverb runtime verification, browser E2E, and full security/integration tests remain to be completed. Placeholder pages intentionally do not claim clinical functionality.
