# MEDICORE Patient Mobile — Step 04.02 audit and implementation report

## Scope

The two supplied Step 04.02 specifications are duplicates. This implementation continues the existing `mobile/patient-app` and `mobile/packages/medicore_core` foundation; it does not create a second patient database or authentication system.

## Implemented

- Native login now requires an installation-scoped device reference and Android/iOS platform, creates or refreshes the canonical `patient_portal_devices` row, and issues a 30-day restricted Sanctum token named for that device.
- Device revocation deletes the matching native tokens. Session listing and individual session revocation are available under `/api/v1/mobile/security/sessions`.
- Mobile registration creates only a `pending_verification` account holder after terms/privacy acceptance. It never creates or links a clinical patient record.
- Added safe identity request/status endpoints backed by `patient_identity_verification_requests`. Requests remain pending for authorized hospital review; the mobile client cannot approve itself or supply arbitrary patient data.
- Added onboarding as a non-authorizing local preference, explicit authentication states, secure-storage installation reference generation, registration UI, password visibility, Material 3 light/dark/system support, English/Myanmar localization delegates, and a dashboard with server-returned authorized counts.
- Added stable mobile routes for session, identity, device and registration flows.

## Explicitly blocked / not fabricated

- Email/phone delivery, OTP, native MFA verification, password recovery delivery, biometric cryptographic unlock, push delivery and Reverb invalidation are not configured or verified in this environment. Their mobile endpoints return an explicit `SERVICE_UNAVAILABLE`/`MFA_REQUIRED` boundary and do not generate fake success, fixed OTPs or fake tokens.
- Registration remains pending until a real contact-verification and identity-link workflow is configured. Successful registration is not patient authorization.
- The app uses `flutter_secure_storage`, but Android Keystore/iOS Keychain behavior, backup exclusions, biometric binding and app-switcher privacy need native platform verification.

## Traceability

| Requirement | Status | Evidence |
| --- | --- | --- |
| Canonical Laravel/Sanctum native login | PASS (static) | `MobilePatientController@login`, restricted bearer token, verified patient link check. |
| Token expiry and device binding | PASS (static) | 30-day token expiry; token name includes canonical device id. |
| Device/session revocation | PASS (static) | Device revoke deletes matching tokens; session endpoints delete only the current user’s mobile tokens. |
| Registration with no automatic MPI link | PASS (static) | `register()` creates pending user only. |
| Email/phone verification and OTP replay protection | BLOCKED | No configured delivery/challenge service was found; no fake OTP was added. |
| MFA cannot be bypassed | PASS (boundary) | MFA-enabled users receive `MFA_REQUIRED` and no token. Native challenge verification remains BLOCKED. |
| MPI/MRN/guardian/hospital-assisted identity | BLOCKED/PARTIAL | Identity request/status uses the existing verification table; staff decision and full guardian workflow require configured services. |
| Flutter build/analyze/test/Android/iOS builds | BLOCKED | `flutter` and `dart` are not installed in this environment. |
| Live PostgreSQL/API smoke test | NOT RUN | Backend service was not running on the local port during audit. |

## Verification performed

- PHP lint and Laravel route inspection are the applicable static checks available here.
- Flutter compiler, formatter, test runner, Android SDK and iOS simulator were not available, so no native build or test result is claimed.
- Production decision: **NO-GO** until contact verification, MFA, identity review, native platform builds and isolated integration tests are available and passing.
