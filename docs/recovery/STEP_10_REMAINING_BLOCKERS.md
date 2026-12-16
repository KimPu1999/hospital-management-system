# Phase 10 remaining blockers

1. Install an approved Redis server/client on native macOS and verify `redis-cli PING`.
2. Install backend Composer dependencies and generate a legitimate lockfile/vendor tree.
3. Apply the additive queue/failed-job schema only through the approved migration procedure after reviewing the live schema.
4. Run Laravel Redis, cache, session, queue, scheduler, lock, rate-limit, and PHPUnit integration tests.
5. Decide whether Laravel Horizon is compatible and authorized before adding it.
6. Implement domain-specific idempotent notification, report, import/export, inventory, equipment, and financial jobs.

Phase 11 must not begin until runtime Redis and Laravel verification is complete.
