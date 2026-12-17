# MEDICORE backend service unavailable recovery

Date: 2026-12-17 (Asia/Rangoon)

## Outcome

The reported frontend error was reproducible from source: `frontend/components/LiveWorkspace.tsx` displays the message from `frontend/lib/api.ts`, whose network-error branch previously returned `Backend service is unavailable`. The backend was not running because `backend/vendor/autoload.php` and `backend/composer.lock` were absent. Laravel Artisan could not be executed until Composer dependencies are restored.

## Evidence

- `backend/artisan`, `backend/bootstrap/app.php`, API routes, controllers, config, migrations, and storage exist.
- `backend/composer.json` is valid and requires Laravel 12, Sanctum, Reverb, Flysystem S3, Predis, PHP 8.2+, and `pdo_pgsql`.
- `curl -4` to Packagist timed out with curl error 28; Composer with `COMPOSER_IPRESOLVE=4` timed out on Packagist.
- PostgreSQL `127.0.0.1:5433` accepted connections and `SELECT 1` returned successfully as `medicore_user` on `medicore_db`.
- Redis has no listening port detected and `redis-cli` is not installed.
- No process was listening on API port 8000.

## Changes made

- Readiness now checks both PostgreSQL and Redis and returns 503 with individual check results when either is unavailable.
- All three frontend clients use consistent `localhost` defaults, preserve HTTP error statuses, and retry safe GET requests once.
- Composer installation invokes the PHP interpreter explicitly, avoiding a broken Composer shebang/PATH combination.
- Local examples and startup documentation now use `localhost` for browser/API origins.

## Acceptance status

BLOCKED: Composer network access and Redis are still required before Laravel can boot and the API can be exercised.
