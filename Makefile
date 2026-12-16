.PHONY: setup dev stop restart status health logs test lint build docs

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
