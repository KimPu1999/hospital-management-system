# Phase 14 remaining blockers

1. Run `make install` with Composer/npm network access to create the backend vendor tree and complete dependency setup.
2. Start or configure approved PostgreSQL on 5433.
3. Install/start approved Redis and MinIO services if required.
4. Run `make dev`, `make health`, browser smoke tests, and repeated-start/stop regression tests with all services available.
5. Add log rotation and complete production-grade service supervision only after runtime validation.

Phase 15 must not begin until the native stack has a successful end-to-end verification.
