# MEDICORE — Phase 01

Production-oriented foundation for a multi-tenant hospital management ecosystem.

This repository was empty at handoff. Phase 01 now contains a Laravel-compatible backend structure, versioned API foundation, PostgreSQL schema, separate Next.js hospital/platform/patient applications, Docker infrastructure, mobile app placeholders, and implementation documentation.

The Laravel dependency tree and Docker/Flutter tooling are environment-dependent. The lightweight `backend/public/index.php` fallback exposes health/version routes for local smoke testing before Composer dependencies are installed. Its health response explicitly reports `runtime=php-fallback`; its readiness endpoint returns HTTP 503 until Laravel, PostgreSQL and Redis are verified.

## Quick start — native macOS development

```sh
cp .env.example .env
make setup
make dev
```

The unified native startup manages the hospital web `:3000`, platform admin `:3001`, patient portal `:3002`, API `:8000`, PostgreSQL `:5433`, Redis `:6379` and Reverb target `:8080`. It does not require Docker. The current repository has a Laravel-compatible PHP fallback but no `artisan`, so queue, Reverb and scheduler are reported as unavailable until the Laravel runtime is installed.

Useful commands:

```sh
make status                 # actual managed PID and port status
make health                 # API, frontend, PostgreSQL and Redis checks
make logs                   # recent logs; make logs SERVICE=api for one service
make stop                  # stops only PID files created by MEDICORE
make restart
make test
```

Ports can be changed without overwriting `.env`:

```sh
MEDICORE_API_PORT=8100 MEDICORE_HOSPITAL_PORT=3100 make dev
```

`make dev` first checks each port. If the port is already owned by a verified MEDICORE process (matching PID, command, working directory and service port), it adopts/reuses that process; repeated `make dev` calls are therefore idempotent. An unrelated process is never killed: startup stops with its PID and an exact port override suggestion. Stale PID files are removed only after the process is confirmed dead. If startup fails halfway through, only processes started by that invocation are cleaned up.

The frontend applications receive `NEXT_PUBLIC_API_URL=http://127.0.0.1:$MEDICORE_API_PORT/api/v1` from the startup script. If an existing value conflicts with the configured API port, startup fails instead of silently sending requests to another backend. PostgreSQL remains on port `5433` by default. Redis is normally expected to be a native service already running; set `MEDICORE_START_REDIS=true` to start a local, loopback-only development Redis process under MEDICORE ownership.

```sh
# Reuse an already-running MEDICORE stack safely
make dev
make dev

# Start Redis under MEDICORE ownership when redis-server is installed
MEDICORE_START_REDIS=true make dev

# Use alternate application ports without changing credentials or databases
MEDICORE_API_PORT=8100 MEDICORE_HOSPITAL_PORT=3100 \
MEDICORE_PLATFORM_PORT=3101 MEDICORE_PATIENT_PORT=3102 make dev

# Inspect ownership and readiness, then stop only verified MEDICORE processes
make status
make health
make stop
```

Only synthetic development data is permitted. Clinical production readiness is **NO-GO**.

See [docs/PHASE_01_IMPLEMENTATION_REPORT.md](docs/PHASE_01_IMPLEMENTATION_REPORT.md).

