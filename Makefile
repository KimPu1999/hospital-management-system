.DEFAULT_GOAL := help
.PHONY: help doctor setup install dev start stop restart status health logs build lint typecheck test verify clean backend frontend platform portal postgres redis reverb minio queue scheduler migrate migrate-status seed backup restore cache-clear security-audit docker-up docker-down mobile-analyze mobile-test mobile-build docs redis-start redis-stop redis-status redis-logs minio-start minio-stop minio-status minio-logs minio-health

help:
	@printf '%s\n' 'MEDICORE native development commands:' '  make doctor          inspect tools, env, ports and services' '  make setup           initialize env files and install dependencies' '  make install         install Composer/npm dependencies only' '  make dev             start the complete managed stack' '  make start           alias for make dev' '  make stop            stop only verified MEDICORE processes' '  make restart         stop then start the managed stack' '  make status          show actual managed service state' '  make health          check API, database, Redis and frontend health' '  make logs SERVICE=x  show service logs (or all)' '  make build           build all Next.js applications' '  make lint            lint PHP source' '  make typecheck       typecheck all frontends' '  make test            run configured tests' '  make verify          doctor plus source/type checks' '  make clean           stop services and remove generated Next output only' '  make backend/frontend/platform/portal  start one application' '  make postgres/redis/reverb/minio/queue/scheduler  inspect/start service' '  make mobile-analyze/test/build  analyze, test, or debug-build Flutter apps' '  make migrate-status  inspect Laravel migrations' '  make migrate         run non-destructive Laravel migrations' '  make seed            run the explicit Laravel seeder command' '  make backup          create a PostgreSQL custom-format backup' '  make restore         restore only with BACKUP_FILE and CONFIRM_RESTORE=YES' '  make cache-clear     clear Laravel application cache' '  make security-audit  run Composer/npm audits without fixing' '  make docker-up/down  optional Docker Compose wrappers';

doctor:; @bash scripts/doctor.sh
setup:; @bash scripts/setup.sh
install:; @bash scripts/install.sh
dev:; @bash scripts/dev.sh
start: dev
stop:; @bash scripts/stop.sh
restart:; @bash scripts/stop.sh && bash scripts/dev.sh
status:; @bash scripts/status.sh
health:; @bash scripts/health.sh
logs:; @bash scripts/logs.sh $(SERVICE)
build:; @for app in frontend platform-admin patient-portal; do (cd $$app && npm run build); done
lint:; @find backend/app backend/routes -name '*.php' -print0 | xargs -0 -n1 php -l
typecheck:; @for app in frontend platform-admin patient-portal; do (cd $$app && npm run typecheck); done
test:; @bash scripts/test.sh
verify:; @bash scripts/verify.sh
clean:; @bash scripts/clean.sh
backend:; @bash scripts/individual.sh backend start
frontend:; @bash scripts/individual.sh frontend start
platform:; @bash scripts/individual.sh platform start
portal:; @bash scripts/individual.sh portal start
postgres:; @bash scripts/postgres.sh
redis:; @bash scripts/redis.sh status
reverb:; @bash scripts/individual.sh reverb start
minio:; @bash scripts/minio.sh status
queue:; @bash scripts/individual.sh queue start
scheduler:; @bash scripts/individual.sh scheduler start
migrate-status:; @bash scripts/artisan-command.sh migrate:status
migrate:; @bash scripts/artisan-command.sh migrate
seed:; @bash scripts/artisan-command.sh db:seed
backup:; @bash scripts/backup.sh
restore:; @bash scripts/restore.sh
cache-clear:; @bash scripts/artisan-command.sh optimize:clear
security-audit:; @bash scripts/security-audit.sh
mobile-analyze:; @for app in mobile/packages/medicore_core mobile/patient-app mobile/doctor-app mobile/nurse-app; do (cd $$app && flutter analyze); done
mobile-test:; @(cd mobile/packages/medicore_core && flutter test)
mobile-build:; @for app in mobile/patient-app mobile/doctor-app mobile/nurse-app; do (cd $$app && flutter build apk --debug --dart-define=API_BASE_URL=$${API_BASE_URL:-http://10.0.2.2:8000/api/v1}); done
docker-up:; @bash scripts/docker.sh up
docker-down:; @bash scripts/docker.sh down
docs:; @printf '%s\n' 'Documentation is in README.md and docs/recovery/'
redis-start:; @bash scripts/redis.sh start
redis-stop:; @bash scripts/redis.sh stop
redis-status:; @bash scripts/redis.sh status
redis-logs:; @bash scripts/redis.sh logs
minio-start:; @bash scripts/minio.sh start
minio-stop:; @bash scripts/minio.sh stop
minio-status:; @bash scripts/minio.sh status
minio-logs:; @bash scripts/minio.sh logs
minio-health:; @bash scripts/minio.sh health
