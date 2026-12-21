# MEDICORE Patient Mobile — Step 04.01 foundation

Implemented:

- Reused `mobile/packages/medicore_core` for a single API client, secure token storage, auth restoration and light/dark Material themes.
- Switched the patient app from browser cookie login to `POST /api/v1/mobile/auth/login` and `GET /api/v1/mobile/auth/me`.
- The mobile API issues a restricted Sanctum token only for an active patient portal account with a verified link. Logout revokes the current token and clears tenant context.
- The first verified tenant context is selected for the initial dashboard request; dashboard data remains server-authoritative and empty/denied when the account is not authorized.
- Added backend boundaries for patient contexts, dashboard counts, device registration/revocation, push capability, and explicit push-provider-not-configured responses.

Not claimed:

- MFA-enabled native login is intentionally blocked with `MFA_REQUIRED` until a real challenge/verification channel is configured.
- Push delivery, realtime transport, background sync, offline clinical data and payment mutations are not fabricated.
- Flutter/Dart were unavailable, so native compilation, analyzer, tests and platform builds are BLOCKED/NOT RUN. The source change is intentionally dependency-light and should be verified after installing the SDK.
