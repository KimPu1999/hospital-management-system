# Authentication API Report

Implemented/fixed routes: `POST /auth/login`, `POST /auth/logout`, `GET /auth/me`, `GET /auth/mfa/status`, `GET /auth/sessions`, `POST /auth/change-password`, `POST /auth/forgot-password`, `POST /auth/reset-password`. Generic invalid-credential errors and login throttling remain enabled. MFA challenge endpoints are not connected to a working TOTP implementation.
