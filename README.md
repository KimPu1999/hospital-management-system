# MEDICORE — Phase 01

Production-oriented foundation for a multi-tenant hospital management ecosystem.

This repository was empty at handoff. Phase 01 now contains a Laravel-compatible backend structure, versioned API foundation, PostgreSQL schema, separate Next.js hospital/platform/patient applications, Docker infrastructure, mobile app placeholders, and implementation documentation.

The Laravel dependency tree and Docker/Flutter tooling are environment-dependent. The lightweight `backend/public/index.php` fallback exposes health/version routes for local smoke testing before Composer dependencies are installed.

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

`make dev` fails if a requested application port is occupied. It never kills or resets unrelated processes/databases. If PostgreSQL or Redis is unavailable, `make health` reports the actual failure. `make setup` preserves an existing `.env` and only installs dependencies when the corresponding tool is available.

Only synthetic development data is permitted. Clinical production readiness is **NO-GO**.

See [docs/PHASE_01_IMPLEMENTATION_REPORT.md](docs/PHASE_01_IMPLEMENTATION_REPORT.md).

