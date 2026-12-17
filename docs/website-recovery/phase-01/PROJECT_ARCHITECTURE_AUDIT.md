# Phase 01 Project Architecture Audit

## Actual architecture

Laravel 12.77 API in `backend/`; three independent Next.js App Router applications in `frontend/`, `platform-admin/`, and `patient-portal/`; Flutter packages/apps in `mobile/`; Python AI service in `ai-services/`; integration foundation in `integrations/`; native startup and health tooling in `scripts/` and `Makefile`; SQL foundation files in `backend/database/migrations/`; documentation in `docs/`.

Present directories verified: backend, frontend, platform-admin, patient-portal, mobile, ai-services, integrations, infrastructure, database, scripts, tests, docs, .github. `docker/` is absent; Docker is not required by the native workflow.

Status: PASS for foundation; NOT READY for complete clinical/enterprise operation because many services are explicit unavailable boundaries.
