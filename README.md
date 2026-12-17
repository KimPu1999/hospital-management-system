# MEDICORE — Phase 01

Production-oriented foundation for a multi-tenant hospital management ecosystem.

This repository was empty at handoff. Phase 01 now contains a Laravel-compatible backend structure, versioned API foundation, PostgreSQL schema, separate Next.js hospital/platform/patient applications, Docker infrastructure, mobile app placeholders, and implementation documentation.

The Laravel dependency tree and Docker/Flutter tooling are environment-dependent. The native startup requires the real Laravel Composer runtime; it does not substitute a PHP fallback server.

## Quick start — native macOS development

```sh
cp .env.example .env
make setup
make dev
```

The unified native startup manages the hospital web `:3000`, platform admin `:3001`, patient portal `:3002`, Laravel API `:8000`, PostgreSQL `:5433`, Redis `:6379` and Reverb target `:8080`. It does not require Docker. `make dev` requires the real Laravel runtime (`backend/artisan` and `backend/vendor/autoload.php`); it never substitutes a PHP fallback server.

Useful commands:

```sh
make help                  # complete command reference
make doctor                # inspect native macOS prerequisites and service state
make install               # install backend/frontend dependencies without resetting data
make verify                # doctor, PHP syntax and frontend typechecks
make status                 # actual managed PID and port status
make health                 # API, frontend, PostgreSQL and Redis checks
make logs                   # recent logs; make logs SERVICE=api for one service
make stop                  # stops only PID files created by MEDICORE
make restart
make test
make build
make backup
make security-audit
```

Ports can be changed without overwriting `.env`:

```sh
MEDICORE_API_PORT=8100 MEDICORE_HOSPITAL_PORT=3100 make dev
```

Configuration precedence is: command-line environment variables, then the root `.env`, then built-in development defaults. `make setup` creates missing `.env`, `backend/.env`, and frontend `.env.local` files without overwriting existing files or keys. Startup parses dotenv values as data; it does not execute `.env` as shell code. `MEDICORE_POSTGRES_PORT=5433`, `MEDICORE_REDIS_PORT=6379`, `MEDICORE_REVERB_PORT=8080`, `MEDICORE_MINIO_PORT=9000`, and `MEDICORE_MINIO_CONSOLE_PORT=9001` are supported aliases.

`make dev` first checks each port. If the port is already owned by a verified MEDICORE process (matching PID, command, working directory and service port), it adopts/reuses that process; repeated `make dev` calls are therefore idempotent. An unrelated process is never killed: startup stops with its PID and an exact port override suggestion. Stale PID files are removed only after the process is confirmed dead. If startup fails halfway through, only processes started by that invocation are cleaned up.

The frontend applications receive `NEXT_PUBLIC_API_URL=http://localhost:$MEDICORE_API_PORT/api/v1` from the startup script. If an existing value conflicts with the configured API port, startup fails instead of silently sending requests to another backend. PostgreSQL remains on port `5433` by default. Redis is normally expected to be a native service already running; set `MEDICORE_START_REDIS=true` to start a local, loopback-only development Redis process under MEDICORE ownership.

```sh
# Reuse an already-running MEDICORE stack safely
make dev
make dev

# Start Redis under MEDICORE ownership when redis-server is installed
MEDICORE_START_REDIS=true make dev

# Or manage the approved native Redis process separately
make redis-start
make redis-status
make redis-logs
make redis-stop

# Use alternate application ports without changing credentials or databases
MEDICORE_API_PORT=8100 MEDICORE_HOSPITAL_PORT=3100 \
MEDICORE_PLATFORM_PORT=3101 MEDICORE_PATIENT_PORT=3102 make dev

# Inspect ownership and readiness, then stop only verified MEDICORE processes
make status
make health
make stop
```

`make migrate` never runs destructive reset/fresh/wipe commands. `make restore` requires both `BACKUP_FILE=/path/to/file.dump` and `CONFIRM_RESTORE=YES`, and only permits local/development environments. Docker is optional and is never started by `make dev`; use `make docker-up` only when a Compose file and Docker are intentionally available.

Only synthetic development data is permitted. Clinical production readiness is **NO-GO**.

## Recovery Phase 16 UI/UX verification

The shared hospital shell now provides route-aware navigation, persisted sidebar and locale preferences, Light/Dark/System appearance modes, mobile drawer behavior, keyboard command-palette access, focus states, sticky table headings and controlled table overflow. Validate the available frontend scope with:

```sh
cd frontend
npm run typecheck
npm run build
```

Phase 16 remains **PARTIAL/BLOCKED** until Laravel, PostgreSQL, Redis, browser automation and Flutter tooling are available for the remaining runtime, performance, accessibility and device checks. See [docs/recovery/STEP_16_FINAL_IMPLEMENTATION_REPORT.md](docs/recovery/STEP_16_FINAL_IMPLEMENTATION_REPORT.md).

## Final Recovery Phase 17 status

The final audit verifies all three web production builds and typechecks, hospital frontend unit tests, backend PHP syntax, route/source inventories, and safe startup/UI fixes. The full system remains **NO-GO for production** until Laravel Composer dependencies, PostgreSQL on `5433`, Redis, private storage, browser/mobile verification, isolated backup restore, and independent clinical/security/financial approvals are complete. See [docs/recovery/STEP_17_MASTER_FINAL_AUDIT_REPORT.md](docs/recovery/STEP_17_MASTER_FINAL_AUDIT_REPORT.md) and [docs/recovery/MEDICORE_FINAL_PROJECT_HANDOVER.md](docs/recovery/MEDICORE_FINAL_PROJECT_HANDOVER.md).

Phase 18 stabilized the verified port conflict path: run `make stop` from the repository root, not inside `frontend/`; it now recognizes verified `next start`/`next-server` processes and stops their matching npm parent safely. Composer installation remains blocked when Packagist is unreachable. See [docs/recovery/STEP_18_STABILIZATION_REPORT.md](docs/recovery/STEP_18_STABILIZATION_REPORT.md).

See [docs/PHASE_01_IMPLEMENTATION_REPORT.md](docs/PHASE_01_IMPLEMENTATION_REPORT.md).

