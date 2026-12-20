# Environment Audit

| Check | Evidence | Status |
|---|---|---|
| PHP | PHP 8.5.6 | PASS |
| Composer | Composer 2.9.8 | PASS |
| Node/npm | Node 22.22.3, npm 10.9.8 | PASS |
| Laravel API | `GET /api/v1/health` HTTP 200 | PASS |
| PostgreSQL | `pg_isready 127.0.0.1:5433` accepting | PASS |
| Redis | `redis-cli ping` = PONG | PASS |
| Platform Admin | `GET /login` HTTP 200 | PASS |
| Reverb | TCP 8080 unavailable | BLOCKED |
| Queue/scheduler | no matching processes found | NOT VERIFIED |
| Laravel migration metadata | `migrate:status`: migration table not found | BLOCKED |
