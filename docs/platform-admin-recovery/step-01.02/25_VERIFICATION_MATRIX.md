# Authentication Verification Matrix

| Feature | Endpoint/page | Status | Evidence/blocker |
|---|---|---|---|
| Login page | `/login` | PASS | Platform build route |
| CSRF initialization | `/sanctum/csrf-cookie` | PASS | HTTP 204 |
| Invalid credentials | `/api/v1/auth/login` | PASS | HTTP 401 generic error |
| Login throttling | `/api/v1/auth/login` | NOT VERIFIED | no repeated test |
| Current user | `/api/v1/auth/me` | NOT VERIFIED | no valid account session |
| Roles/permissions | `/api/v1/auth/me` | NOT VERIFIED | no valid account session |
| MFA status | `/api/v1/auth/mfa/status` | PASS | unauthenticated request rejected |
| MFA enrollment/challenge | auth API/UI | NOT IMPLEMENTED | TOTP dependency absent |
| Sessions | `/api/v1/auth/sessions` | NOT VERIFIED | no valid account session |
| Logout | `/api/v1/auth/logout` | NOT VERIFIED | no valid account session |
| Forgot password | `/api/v1/auth/forgot-password` | BLOCKED | trusted mailer unavailable |
| Reset password | `/api/v1/auth/reset-password` | NOT VERIFIED | no delivered token |
| Change password | `/api/v1/auth/change-password` | NOT VERIFIED | no valid account session |
| CORS | preflight 3001 | PASS | HTTP 204 exact origin |
| Browser flows | all auth pages | BLOCKED | browser tool unavailable |
