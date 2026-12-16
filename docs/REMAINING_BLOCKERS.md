# Remaining Blockers

1. Restore network access or provide an approved Composer cache, then run `composer install` and commit the resulting `composer.lock`.
2. Complete/verify the Laravel application bootstrap (`artisan`, `bootstrap/app.php`, config, storage and runtime entrypoint).
3. Start PostgreSQL on port 5433 and verify the configured database role/database without resetting existing data.
4. Install/configure Redis if required; set `MEDICORE_START_REDIS=true` only for an explicitly requested local Redis process.
5. Run migrations only after schema review and explicit database target verification.
6. Execute authenticated API, authorization, tenant-isolation, browser and mobile tests with synthetic data.

Production clinical readiness remains **NO-GO**.
