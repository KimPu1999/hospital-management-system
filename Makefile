.PHONY: setup dev up down migrate seed test lint build health logs queue docs
setup:
\tcp -n .env.example .env 2>/dev/null || true
\tcomposer install --no-interaction
\tcd frontend && npm install
up:
\tdocker compose up -d
down:
\tdocker compose down
dev:
\t@echo "Run: php -S 127.0.0.1:8000 -t backend/public; cd frontend && npm run dev"
migrate:
\tpsql "$${DATABASE_URL:-postgresql://medicore:medicore@127.0.0.1:5433/medicore_hms}" -f backend/database/migrations/0001_phase01_schema.sql
seed:
\t@echo "Seed accounts are environment-driven; no production credentials are committed."
test:
\tcomposer test
lint:
\tcomposer lint
build:
\tcd frontend && npm run build
health:
\tcurl -fsS http://127.0.0.1:8000/api/v1/health
logs:
\tdocker compose logs -f
queue:
\t@echo "Laravel queue worker: php artisan queue:work --tries=3"
docs:
\t@echo "Documentation is in docs/"
