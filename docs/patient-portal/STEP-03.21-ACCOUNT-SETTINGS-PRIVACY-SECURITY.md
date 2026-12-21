# MEDICORE Patient Portal — Step 03.21

## Implemented safe scope

- Account-scoped settings summary at `GET /api/v1/patient/settings`.
- Language, theme, timezone, date/time, text size, reduced motion, high contrast and spacing preferences at `GET/PATCH /api/v1/patient/settings/preferences`.
- Current-password password change with server-side session rotation and revocation of other registered sessions.
- Actual registered session listing, selected-session revocation and revoke-others operations.
- Actual registered trusted-device listing and revocation.
- Patient-visible security activity from the existing append-only `security_events` table.
- Privacy summary from canonical sharing grants, consent history and guardian records.
- Patient-visible portal access history from `patient_portal_access_events`.
- Asynchronous privacy request and personal data export request foundations, with current-password verification and no direct clinical-record deletion.
- Sharing-grant revocation with account and tenant ownership checks.
- Account deactivation is a reviewed request; it does not delete the MPI, MRN, clinical, financial or security records.
- Revoked registered sessions are rejected by `RejectRevokedSession` on protected API groups.
- Responsive settings UI for `/settings`, `/settings/account`, `/settings/preferences`, `/settings/security` and `/settings/privacy` (the optional catch-all route also supports the settings subpaths).

## Explicitly unavailable

Email/phone change, OTP delivery, TOTP/WebAuthn enrollment, recovery-code regeneration and consent withdrawal are not reported as successful. The API returns `503 SECURITY_SERVICE_NOT_CONFIGURED` until the approved delivery/authenticator/canonical consent services are configured. Existing verified contacts and historical consent evidence remain unchanged.

## Verification

- PHP lint: PASS for controller, middleware, routes and bootstrap.
- Laravel route registration: PASS for settings/security/privacy routes.
- PHPUnit: PASS — 1 test, 1 assertion (existing foundation health test).
- Patient portal production build: PASS — settings catch-all route generated; 70 routes built.
- Unauthenticated API smoke: PASS — `GET /api/v1/patient/settings` returns `401`.
- Unauthenticated page smoke: PASS — `/settings/security` returns `200`.
- Live PostgreSQL migration/application: NOT RUN in this environment; the additive migration must be applied by the approved database migration process.
- Authenticated browser flow, Redis/Reverb and export worker verification: NOT RUN without a connected patient account and configured services.
