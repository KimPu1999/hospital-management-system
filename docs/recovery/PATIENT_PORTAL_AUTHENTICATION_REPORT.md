# MEDICORE Patient Portal Authentication Report

Date: 2026-12-17

## Root causes found

- The old patient endpoint intentionally returned HTTP 503 `PATIENT_AUTH_SERVICE_NOT_CONFIGURED` for login.
- The patient login UI did not redirect after authentication and stored no usable patient session state in the page flow.
- Patient API routes were not explicitly rejecting authenticated staff users.
- Patient registration and password recovery routes were placeholders.

## Implemented

- Patient login now verifies active status, password hash, and a verified `patient_portal_links` record before creating a Laravel `web` session.
- Patient logout invalidates the session and regenerates CSRF state.
- Patient registration creates a pending-verification account only; it never links the account to an existing medical record automatically.
- Forgot-password creates a hashed, expiring reset token and returns enumeration-safe messaging.
- Reset-password verifies the hashed token, updates the password with Laravel hashing, and consumes the token.
- Patient resources now return HTTP 403 unless the authenticated user has a verified, non-revoked patient portal link.
- Staff access to patient resources was tested and rejected.
- The existing idempotent development provisioning command supplies a verified synthetic patient account when explicitly configured.

## Verified live flow

- Patient login: HTTP 200.
- `/api/v1/auth/me` after patient login: HTTP 200.
- `/api/v1/patient/dashboard`: HTTP 200.
- Patient logout: HTTP 200.
- Staff session requesting `/api/v1/patient/dashboard`: HTTP 403.
- Invalid patient credentials: HTTP 401.
- CSRF protection remains active.

No vendor files, APP_KEY, PostgreSQL data reset, or patient identity bypass was used.
