# Step 01.15 sanitized evidence index

Captured 2026-12-20 Asia/Yangon. No secrets, cookies, tokens, patient data or raw environment values are stored.

## Runtime

- PHP 8.5.6; Composer 2.9.8; Node.js 22.22.3; npm 10.9.8.
- Laravel GET /api/v1/health: HTTP 200.
- Platform Admin GET /dashboard and /settings: HTTP 200.
- Laravel route inventory: 57 api/v1/platform routes.
- Next production build: 26/26 App Router routes generated successfully.

## Authentication/API smoke

- Existing development Sanctum CSRF-cookie flow completed.
- Configured seed platform administrator login: HTTP 200.
- Authenticated overview endpoints passed: dashboard, workspace, onboarding, billing, modules, identity, analytics, support, system, security and settings — 11/11 HTTP 200.

## Explicit limits

- Browser automation and screenshots: NOT AVAILABLE.
- Full unit/feature/E2E/load/concurrency suites: NOT EXECUTED in this run.
- PostgreSQL integrity, cross-tenant isolation, backup/restore and production-provider readiness: NOT VERIFIED.
- Evidence is local development evidence only; it is not production or clinical approval.
