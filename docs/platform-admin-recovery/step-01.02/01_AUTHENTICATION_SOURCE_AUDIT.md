# Step 01.02 Authentication Source Audit

The authoritative platform authentication path is Laravel Sanctum stateful session auth through `AuthController`, with the Platform Admin Next.js API client using credentialed fetch and `/sanctum/csrf-cookie`. The platform shell now calls `/api/v1/auth/me` before rendering protected pages. Existing MFA/recovery/session tables are present, but MFA UI and TOTP provider are not implemented.
