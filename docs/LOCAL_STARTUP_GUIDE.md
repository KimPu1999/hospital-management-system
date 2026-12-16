# Local Startup Guide

```sh
make setup
make status
make dev
make health
make logs
make stop
```

Native defaults: hospital 3000, platform 3001, patient 3002, API 8000, PostgreSQL 5433, Redis 6379 and Reverb 8080. Override app ports without changing credentials:

```sh
MEDICORE_API_PORT=8100 MEDICORE_HOSPITAL_PORT=3100 make dev
```

If a port is occupied by an unverified process, startup stops safely and reports the PID. It does not kill unrelated applications. Laravel queue, scheduler and Reverb start only when `artisan` exists; Redis starts under MEDICORE ownership only when `MEDICORE_START_REDIS=true`.
