# Phase 14 health check report

`make health` checks API liveness/readiness, hospital frontend, PostgreSQL, Redis CLI, and Laravel Redis. It reports failures rather than fabricating readiness. Current service health is blocked by unavailable API/database/Redis/Laravel runtime.
