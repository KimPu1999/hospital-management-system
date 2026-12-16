# API Audit

`backend/routes/api.php` contains approximately 190 explicit route declarations and broad phase resource maps. Frontend API clients use `/api/v1`. The fallback currently proves only HTTP routing for health/version/context and deliberately rejects authentication and application readiness.

Status: **PARTIAL / BLOCKED**. Route-to-controller-to-model execution, authentication, authorization, request validation, response contracts and database persistence cannot be verified without Laravel dependencies and PostgreSQL. `health` reports server/fallback availability; `ready` now returns 503 when required runtime services are unverified.
