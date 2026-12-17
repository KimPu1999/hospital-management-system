# Phase 01 Command Evidence

Date: 2026-12-17

- `composer validate`: PASS
- `composer check-platform-reqs`: PASS for PHP 8.5.6 and required extensions
- `composer audit --format=summary --no-interaction`: PASS — no security vulnerability advisories found; exit 0
- `php artisan --version`: PASS — Laravel Framework 12.77.0
- `make typecheck`: PASS for frontend, platform-admin, patient-portal
- `make build`: PASS for all three Next.js applications after the build/dev cache guard was added
- `make health`: PASS — API, readiness, hospital frontend, PostgreSQL, Redis, Laravel Redis
- Fresh CSRF/login: PASS — staff and patient login each returned CSRF 204/login 200
- HTTP response timings: API health 0.208s, readiness 0.388s, frontend pages 0.096–0.194s in this local run
- `php artisan migrate:status`: BLOCKED — migration table not found
- Browser screenshots/console: NOT VERIFIED — browser-control runtime unavailable
- Flutter/Dart: BLOCKED — SDK unavailable
