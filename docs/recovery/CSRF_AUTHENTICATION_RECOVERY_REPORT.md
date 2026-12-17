# MEDICORE CSRF / Sanctum Authentication Recovery Report

Date: 2026-12-17

## Root cause

The failing request was `POST /api/v1/auth/login` from the frontend login form. The login pages sent `X-CSRF-Exempt: 1`; the shared fetch clients removed that marker and skipped `/sanctum/csrf-cookie`, so the request contained the session cookie but no decoded `X-XSRF-TOKEN` header. Laravel correctly returned HTTP 419.

The previous frontend also persisted Sanctum bearer tokens in `localStorage`, while Laravel was configured for stateful Sanctum/session authentication. This was replaced with cookie-backed sessions.

The active `.env.local` files then revealed a second local-only failure mode: all Next.js applications were configured for `127.0.0.1:8000` while users opened the frontend at `localhost`. The CSRF/session cookies are host-scoped, so that mixed-host setup caused the browser to omit the expected cookie/header pair and reproduce HTTP 419. All three active frontend env files now use `http://localhost:8000` consistently.

## Implemented changes

- `backend/app/Http/Controllers/Api/AuthController.php`
  - Successful staff login now regenerates the session and calls the `web` session guard.
  - Login no longer creates or returns a bearer token.
  - Logout logs out the session, invalidates it, and regenerates the CSRF token.
- `frontend/lib/api.ts`, `platform-admin/lib/api.ts`, `patient-portal/lib/api.ts`
  - Every mutation initializes Sanctum CSRF state before sending.
  - Concurrent mutations share one in-flight CSRF request.
  - Requests always use `credentials: include` and send the decoded `X-XSRF-TOKEN` value.
  - The custom CSRF bypass marker was removed.
  - Bearer-token reads/writes were removed; credentials are not stored in localStorage.
  - HTTP 419 is surfaced as `CSRF_EXPIRED` without blindly retrying non-idempotent requests.
- Staff and patient login pages no longer bypass CSRF, store tokens, or allow duplicate submissions while loading.
- `frontend/lib/realtime.ts`, `platform-admin/lib/realtime.ts`, `patient-portal/lib/realtime.ts` now use credentialed session authentication rather than localStorage bearer tokens.
- `backend/.env.example` now lists the exact `localhost` and `127.0.0.1` origins for all three local frontends.

## Runtime configuration verified

- Session driver: Redis
- Session connection: `default`
- Session cookie: `medicore_session`
- Session domain: blank/host-only, so localhost and 127.0.0.1 cookies are not incorrectly shared
- Local cookie security: `secure=false` for HTTP development only
- SameSite: `lax`
- Sanctum stateful domains: `localhost:3000`, `localhost:3001`, `localhost:3002`, and matching `127.0.0.1` origins
- CORS: exact six local origins, credentialed, no wildcard origin
- Active frontend API/backend origin: `http://localhost:8000` for all three local apps; no localhost/127.0.0.1 mixing
- Laravel `bootstrap/app.php`: `statefulApi()` remains enabled

## Verification

- `GET /sanctum/csrf-cookie` from each frontend origin: HTTP 204.
- Response included `XSRF-TOKEN` and `medicore_session` cookies.
- Cookies were host-only, non-secure for local HTTP, and the session cookie remained HttpOnly.
- CORS preflight returned the requesting exact origin, `Access-Control-Allow-Credentials: true`, and `X-XSRF-TOKEN` in allowed headers.
- Login without the XSRF header: HTTP 419, confirming CSRF protection remains active.
- Login with the decoded XSRF header and invalid credentials: HTTP 401, proving the request passed CSRF validation.
- Unauthenticated `/api/v1/auth/me`: HTTP 401.
- Unauthenticated logout with a valid CSRF header: HTTP 401.
- Patient auth with a valid CSRF header: HTTP 503 from the existing explicit `PATIENT_AUTH_SERVICE_NOT_CONFIGURED` boundary, not HTTP 419.
- `make health`: API, readiness, PostgreSQL, Redis, and Laravel Redis checks passed.
- Hospital `/login` (3000), platform admin `/` and `/dashboard` (3001), and patient `/login` (3002) responded successfully. Platform admin has no `/login` route; its shared API client now uses the same credentialed CSRF flow.
- PHP lint and TypeScript checks passed for the backend and all three frontends.

## Remaining blockers

There are no existing users in the local PostgreSQL database, so a valid credential login and authenticated dashboard/session-refresh flow could not be executed without creating test data. The patient authentication controller is intentionally an explicit 503 boundary because its underlying patient identity service is not configured. No database reset, user creation, token logging, vendor modification, CSRF exclusion, APP_KEY change, or credential storage in localStorage was performed.

Browser automation was not available in this runtime; the browser exchange was verified with credentialed HTTP requests and the live frontend page endpoints. The frontend code path now performs the same cookie/header exchange in the browser.
