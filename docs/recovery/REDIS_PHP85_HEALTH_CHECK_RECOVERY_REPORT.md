# MEDICORE Redis / PHP 8.5 / Health Recovery Report

Date: 2026-12-17

## Result

The Laravel backend is operational on `127.0.0.1:8000`. Redis is installed and running on `127.0.0.1:6379`; Laravel readiness now reports both PostgreSQL and Redis healthy.

## Implemented fixes

- Installed Homebrew `redis@8.2` (Redis `8.2.13`) and started it as the `sh.brew.redis@8.2` service. The existing Composer cache was preserved.
- Configured Laravel cache, session, queue, and Redis client integration for Redis/Predis. No Redis flush or database reset was performed.
- Removed `static` only from the two `Artisan::command()` closures in `backend/routes/console.php`. This removes the PHP 8.5 “Cannot bind an instance to a static closure” warning while preserving unrelated static closures.
- Improved managed-service detection for Homebrew Redis and Laravel’s PHP built-in server.
- Improved managed Next.js startup readiness and switched managed Next.js launches to the project-local `node_modules/.bin/next` binaries.
- Improved health reporting so missing PHP, Composer autoload, Redis CLI, or Laravel Redis connectivity is reported as a clear blocked/failure state.
- Set `MEDICORE_START_REDIS=true`; the startup script safely reuses a verified existing Redis process.

## Verified commands and results

- `composer validate --no-check-publish`: passed.
- `composer show laravel/framework`: Laravel `v12.77.0` installed.
- `composer check-platform-reqs`: passed on PHP `8.5.6`, including `ext-pdo_pgsql`.
- `ls -la composer.lock vendor/autoload.php`: both exist; lock file is Composer-generated and autoload file is Composer-generated.
- `php artisan --version`: Laravel Framework `12.77.0`.
- `php artisan about`: cache, session, queue, and database drivers show Redis/Redis/Redis/pgsql.
- `php artisan route:list`: passed.
- `php artisan schedule:list`: passed without the PHP 8.5 static-closure warning.
- `php artisan medicore:redis-check`: Redis PING and temporary namespaced key read/write passed.
- `make health`: passed `api`, `backend_ready`, `hospital`, `postgres`, `redis`, and `laravel_redis`.
- `GET /api/v1/health`: HTTP 200.
- `GET /api/v1/ready`: HTTP 200 with `application: true`, `database: true`, and `redis: true`.
- `redis-cli -h 127.0.0.1 -p 6379 ping`: `PONG`.
- `pg_isready` on PostgreSQL port `5433`: passed.

`php artisan migrate:status` reached Laravel successfully but reported `Migration table not found`; no migration was run because changing database state was outside recovery scope.

## Startup status

`make status` verifies Redis, Laravel API, hospital frontend, platform admin, and patient portal listeners. `make dev` correctly reuses the verified port-backed services. In this managed shell, a newly backgrounded portless Laravel queue worker can start successfully but is terminated before the launcher can adopt it; the queue worker itself was independently verified running with the Redis queue command. The launcher refuses to claim or terminate any unverified process.

The backend health/readiness requirement is not blocked. The remaining startup-shell limitation is recorded rather than hidden.

## Files changed

- `backend/.env`, `backend/.env.example`
- `.env`, `.env.example`
- `backend/routes/console.php`
- `scripts/dev-common.sh`
- `scripts/dev.sh`
- `scripts/health.sh`

No `artisan` bypass, fake autoloader, fake vendor file, fabricated lock file, PHP reinstall, TLS bypass, APP_KEY regeneration over an existing key, Redis flush, or PostgreSQL reset was performed.
