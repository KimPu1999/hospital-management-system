# Authentication Audit

Implemented/fixed: platform login route, CSRF-aware credential submission, protected shell check, backend `/auth/me` and `/auth/logout` outside tenant context, logout redirect, and named backend login fallback.

Evidence: CSRF HTTP 204; invalid credentials HTTP 401 `INVALID_CREDENTIALS`; unauthenticated platform API with JSON negotiation HTTP 401; login page HTTP 200. Valid administrator credentials, MFA, recovery, expiry and browser cookie persistence are NOT VERIFIED.
