# MEDICORE Invalid Credentials / Authentication Recovery Report

Date: 2026-12-17

## Root cause

The resolved Laravel database was `medicore_db` on PostgreSQL `127.0.0.1:5433`, but it contained zero users, tenants, roles, or memberships. Therefore every credential submission correctly failed the user lookup and returned the generic HTTP 401 `INVALID_CREDENTIALS` response. This was an account-provisioning/data-state problem, not a password hashing or Sanctum dependency problem.

The staff login path was also creating bearer tokens even though the application is configured for stateful Sanctum sessions. It now establishes the `web` session guard instead.

## Implemented fixes

- Added `medicore:provision-dev-accounts`, a local/testing-only, idempotent provisioning command.
- The command accepts environment-provided credentials for platform administrator, hospital administrator, doctor, nurse, receptionist, pharmacist, laboratory technician, accountant, and patient accounts.
- Existing users are never overwritten and existing passwords are never changed automatically.
- New passwords use Laravel `Hash::make`; no plaintext password is stored or logged.
- Provisioning creates a development tenant, organization, hospital, branch, role, tenant membership, scoped role assignment, and hospital membership for staff accounts.
- Patient provisioning creates a verified patient portal link without granting staff clinical access.
- Added patient login/logout using the same Sanctum session flow and verified patient portal link.
- Staff login now uses the Laravel `web` guard and session regeneration; it no longer returns a bearer token.
- Logout now handles Sanctum `TransientToken` correctly, invalidates the session, and regenerates the CSRF token.
- `bootstrap/app.php` registers the command directory.
- The patient frontend now reports successful session login instead of claiming the identity service is unavailable.

## Database verification

Before provisioning:

- Database: `medicore_db`
- Driver: PostgreSQL
- Port: `5433`
- Users: `0`
- Tenants: `0`
- Roles: `0`
- Tenant memberships: `0`
- Hospital memberships: `0`
- Role assignments: `0`
- No password hashes were exposed.

After explicit local synthetic provisioning:

- One platform administrator and one patient account exist.
- One development tenant/workspace, hospital, branch, two scoped roles, tenant memberships, and role assignments exist.
- Provisioning was run twice; the second run created zero new accounts and did not change existing passwords.

## Authentication verification

Using authorized local synthetic credentials supplied to the provisioning command:

- Staff valid login: HTTP 200.
- Staff `/api/v1/auth/me`: HTTP 200 after login.
- Staff `/api/v1/auth/contexts`: HTTP 200 with the development workspace.
- Staff logout: HTTP 200.
- Staff profile after logout: HTTP 401.
- Staff invalid password: HTTP 401 with generic invalid-credentials messaging.
- Patient invalid password: HTTP 401.
- Patient valid login: HTTP 200.
- Patient profile after login: HTTP 200.
- Patient logout: HTTP 200.
- Patient profile after logout: HTTP 401.
- CSRF protection remains active; requests without the CSRF header continue to receive HTTP 419.
- No bearer token or password was returned to or stored by the frontend.

## Required Laravel checks

- `php artisan --version`: Laravel Framework 12.77.0.
- `php artisan config:clear`: passed.
- `php artisan route:list`: passed.
- `php artisan migrate:status`: reports `Migration table not found` because this project uses SQL foundation migrations rather than Laravel migration records. No migration or database reset was run.
- `make health`: API, readiness, PostgreSQL, Redis, and Laravel Redis checks passed.
- PHP lint passed for the new command and authentication controllers.
- TypeScript checks passed for the three frontend applications.

## Remaining blockers

The provisioning command supports all requested role types, but only the explicitly configured platform administrator and patient credentials were provisioned for this verification. Additional accounts require their own environment-provided credentials. The platform admin application has no dedicated `/login` page; its shared API client is session-ready and its root/dashboard pages are available.

Browser automation was unavailable in this runtime, so authentication was verified with live credentialed HTTP requests against the running Laravel API and live frontend endpoints. No database reset, `migrate:fresh`, vendor modification, APP_KEY change, authentication bypass, or production password overwrite was performed.
