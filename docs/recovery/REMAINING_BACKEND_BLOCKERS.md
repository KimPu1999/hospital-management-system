# Remaining MEDICORE backend blockers

1. Packagist access: `repo.packagist.org` cannot be resolved in the normal environment and times out with approved IPv4 access. User action: restore DNS/proxy/firewall access or provide a matching `composer.lock` and complete offline Composer cache.
2. Laravel dependencies: `backend/vendor/autoload.php` is absent. Until restored, Artisan, routes, health endpoints, migrations, authentication, and API tests are blocked.
3. Redis: `redis-cli` is unavailable and no listener was detected on 6379. Start/configure the expected Redis service, then run the Laravel Redis check.
4. Laravel migration state: direct PostgreSQL identity and connectivity passed, but migration status was not run because Artisan is blocked. No migrations were run, and no destructive database command was used.
5. Full integration acceptance: login, Sanctum cookies, tenant context, authorized module reads/writes, and frontend browser flow remain unverified until blockers 1–3 are cleared.

## Safe recovery sequence

```text
restore Packagist or offline Composer inputs
make install
start Redis on 127.0.0.1:6379
php artisan about
php artisan route:list
php artisan migrate:status
php artisan serve --host=127.0.0.1 --port=8000
curl -i http://localhost:8000/api/v1/health
curl -i http://localhost:8000/api/v1/ready
```

Do not use `migrate:fresh` or `db:wipe`.
