# MEDICORE Final Project Handover

## Architecture

Laravel-compatible API and PostgreSQL migration foundations are under `backend/`; Next.js hospital UI is under `frontend/`; AI foundation is under `ai-services/`; mobile directories are placeholders with no complete Flutter app artifacts; deployment and operational guidance is under `docs/`.

## Local commands

```sh
cp .env.example .env
composer install --no-interaction
cd frontend && npm install && npm run dev
```

Use synthetic data only. `docker compose up -d` starts local Postgres/Redis/MinIO/Mailpit when Docker is available. Do not point it at production data.

## Verification commands

```sh
find backend/app backend/routes -name '*.php' -print0 | xargs -0 -n1 php -l
python3 -m py_compile ai-services/app/main.py
cd frontend && npm run typecheck && npm run build
git diff --check
```

## Deployment/recovery

Use the Phase 29 deployment and Phase 28 backup/DR runbooks only after approved staging infrastructure, secret management, backups, rollback and clinical/financial gates exist. No release artifact, cloud resource, mobile signing key or production credential is stored here.
