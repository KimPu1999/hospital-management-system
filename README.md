# MEDICORE — Phase 01

Production-oriented foundation for a multi-tenant hospital management ecosystem.

This repository was empty at handoff. Phase 01 now contains a Laravel-compatible backend structure, versioned API foundation, PostgreSQL schema, separate Next.js hospital/platform/patient applications, Docker infrastructure, mobile app placeholders, and implementation documentation.

The Laravel dependency tree and Docker/Flutter tooling are environment-dependent. The lightweight `backend/public/index.php` fallback exposes health/version routes for local smoke testing before Composer dependencies are installed.

## Quick start

```sh
cp .env.example .env
composer install --no-interaction
cd frontend && npm install && npm run dev
```

Apps: hospital web `:3000`, platform admin `:3001`, patient portal `:3002`, API `:8000`, Postgres `:5433`, Redis `:6379`, Reverb target `:8080`, MinIO `:9000/:9001`, Mailpit `:8025`.

Only synthetic development data is permitted. Clinical production readiness is **NO-GO**.

See [docs/PHASE_01_IMPLEMENTATION_REPORT.md](docs/PHASE_01_IMPLEMENTATION_REPORT.md).

