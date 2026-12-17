# MEDICORE Login Authentication Fix Report

Date: 2026-12-17

## Actual root causes

1. The live PostgreSQL database was correct (`medicore_db` on `127.0.0.1:5433`) but initially contained no users, tenants, roles, or memberships.
2. The local `.env` password for `admin@example.test` did not match the password used when the synthetic account was created. The account lookup and Laravel hash verification were working; the configured credential was stale.
3. The frontend previously mixed `localhost` and `127.0.0.1`, which caused browser cookie/CSRF host mismatches. The active `.env.local` files are now aligned to `http://localhost:8000`.
4. The ignored root `.env` had become stale after the database password reset. It is now synchronized with the verified local administrator hash.
5. Password policy was inconsistent: some flows required 12+ characters while local recovery accounts used shorter development credentials.

## Implemented fixes

- Added `backend/app/Console/Commands/ProvisionDevelopmentAccounts.php`.
  - Local/testing-only and idempotent.
  - Supports platform administrator, hospital administrator, doctor, nurse, receptionist, pharmacist, laboratory technician, accountant, and patient accounts.
  - Requires environment-provided email/password values.
  - Never overwrites an existing password.
  - Creates scoped development tenant, hospital, branch, role, membership, and patient portal link records.
- Added `backend/app/Console/Commands/ResetDevelopmentPassword.php`.
  - Resets only an existing account belonging to the `medicore-dev` workspace.
  - Requires `APP_ENV=local` or `testing`.
  - Reads the replacement password from an environment variable, never a command argument.
  - Uses Laravel `Hash::make` and does not display or log the password.
- Registered both commands through `backend/bootstrap/app.php`.
- Staff login uses the Laravel `web` guard and stateful Sanctum session.
- Patient login requires an active account and verified `patient_portal_links` record.
- Logout correctly handles Sanctum `TransientToken`, invalidates the session, and regenerates CSRF state.
- Active frontend `.env.local` files use `localhost:8000` consistently.
- Email lookup trims whitespace and normalizes email casing before validation and lookup.
- Password validation is now consistently `min:8|max:12` for patient registration, password reset/change validation, development provisioning, and local password recovery UI fields.

## Exact local recovery commands

Provision configured accounts without exposing passwords:

```bash
cd /Users/kimpu/Desktop/Hospital-management-system/backend
MEDICORE_DEV_PLATFORM_ADMIN_EMAIL=admin@example.test \
MEDICORE_DEV_PLATFORM_ADMIN_PASSWORD='your-authorized-local-password' \
php artisan medicore:provision-dev-accounts
```

Reset the existing local administrator from the password stored in the root development environment:

```bash
cd /Users/kimpu/Desktop/Hospital-management-system/backend
SEED_ADMIN_PASSWORD="$(awk -F= '$1=="SEED_ADMIN_PASSWORD"{print substr($0,index($0,"=")+1)}' ../.env)" \
php artisan medicore:reset-dev-password admin@example.test \
  --password-env=SEED_ADMIN_PASSWORD
```

The same command can reset the authorized patient development account without placing the password in shell history:

```bash
MEDICORE_DEV_PATIENT_PASSWORD='your-authorized-8-to-12-character-password' \
php artisan medicore:reset-dev-password patient@example.test \
  --password-env=MEDICORE_DEV_PATIENT_PASSWORD
```

The currently configured local administrator is `admin@example.test`; its local development password was updated to the compliant value in `.env`. Production credentials were not changed.

## Verification results

- Database: `medicore_db`, PostgreSQL, port `5433`.
- User password hash verification: passed without exposing the hash.
- Laravel guard: `web` session; provider: `App\\Models\\User`.
- Sanctum stateful domains and Redis-backed sessions: verified.
- `php artisan --version`: Laravel Framework 12.77.0.
- `php artisan config:clear`: passed.
- `php artisan route:list`: passed.
- `php artisan migrate:status`: reports `Migration table not found`; this project uses SQL foundation migrations and no reset was run.
- `make health`: API, readiness, PostgreSQL, Redis, and Laravel Redis checks passed.
- Localhost CSRF initialization: passed.
- Localhost configured administrator login using the synchronized environment credential: HTTP 200.
- Fresh-CSRF login with uppercase and space-padded email: HTTP 200 after normalization.
- Valid staff login: HTTP 200.
- Staff `/auth/me`: HTTP 200 after login.
- Staff tenant contexts: HTTP 200 with the assigned development workspace.
- Valid patient login: HTTP 200.
- Verified local development password hashes after reset: admin and patient checks passed; password values and hashes were not logged.
- Fresh-CSRF staff login from `http://localhost:3000`: HTTP 200.
- Fresh-CSRF patient portal login from `http://localhost:3002`: HTTP 200.
- Invalid credentials: HTTP 401.
- Logout: HTTP 200; post-logout profile: HTTP 401.
- Frontend pages on ports 3000, 3001, and 3002: reachable.

## Remaining blockers

Only explicitly configured development accounts exist. Additional role accounts require their own environment-provided credentials. The platform admin frontend has no dedicated `/login` route, but its shared session API client and dashboard are available. Browser automation was unavailable in the runtime; live credentialed HTTP requests and frontend endpoints were verified instead.
