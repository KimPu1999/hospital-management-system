.PHONY: setup dev stop restart status health logs test lint build docs redis-start redis-stop redis-status redis-logs

setup:
	@bash scripts/setup.sh

dev:
	@bash scripts/dev.sh

stop:
	@bash scripts/stop.sh

restart: stop dev

status:
	@bash scripts/status.sh

health:
	@bash scripts/health.sh

logs:
	@bash scripts/logs.sh $(SERVICE)

test:
	@bash scripts/test.sh

lint:
	@find backend/app backend/routes -name '*.php' -print0 | xargs -0 -n1 php -l

build:
	@cd frontend && npm run build

docs:
	@echo "Documentation is in docs/"

redis-start:
	@bash scripts/redis.sh start

redis-stop:
	@bash scripts/redis.sh stop

redis-status:
	@bash scripts/redis.sh status

redis-logs:
	@bash scripts/redis.sh logs
