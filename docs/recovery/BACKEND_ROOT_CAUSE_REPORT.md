# MEDICORE backend root-cause report

## Primary root cause

The backend service was unavailable because the repository contains a Laravel source tree but no installed Composer dependency tree. `backend/vendor/autoload.php` is missing and no `composer.lock` is tracked or present. Therefore `php artisan`, route discovery, Laravel HTTP boot, and all API requests cannot run.

## Contributing causes

1. Packagist DNS/network access fails in the normal shell (`curl error 6`) and times out even with approved external IPv4 access (`curl error 28`).
2. PostgreSQL was initially inaccessible from the restricted shell, but an approved direct check proved the configured server and credentials work. This is not the root cause.
3. Redis is not verified: no `redis-cli` is installed and no listener was found on 6379. The configured cache, session, queue, and the repaired readiness check require Redis.
4. The frontend network-error branch obscured the missing backend process by returning a generic message. It now reports the concrete port/process action while preserving HTTP 401/403/419/5xx responses.

## Not observed

No evidence currently supports a missing Laravel route, CORS rejection, authentication failure, tenant middleware failure, SQL exception, or bootstrap exception; those require a working vendor tree and running application to test.

## Required next action

Restore network access to `repo.packagist.org` (or provide a complete compatible Composer cache/lock file), then run `make install` once. Start Redis, run Laravel verification, and only then classify API/auth/module behavior.
