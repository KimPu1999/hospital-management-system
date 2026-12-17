# API connection verification

## Source verification

- API prefix is `/api/v1` in `backend/routes/api.php`.
- `GET /api/v1/health`, `GET /api/v1/ready`, and `GET /api/v1/version` are defined.
- Frontend clients construct URLs from `NEXT_PUBLIC_API_URL` and do not add a second `/api/v1` prefix.
- CORS allows the configured localhost and 127.0.0.1 ports with credentials; CSRF protection was not disabled.

## Runtime results

| Check | Result |
|---|---|
| Laravel HTTP server on 8000 | BLOCKED: vendor/autoload.php missing; no listener |
| `/api/v1/health` | BLOCKED: application cannot boot |
| `/api/v1/ready` | BLOCKED: application cannot boot |
| Composer validation | PASS: composer.json valid |
| PostgreSQL readiness | PASS: accepting connections on 5433 |
| PostgreSQL `SELECT 1` | PASS |
| Redis 6379 | BLOCKED: no CLI/listener verified |
| CORS/browser flow | BLOCKED until API runs |

The endpoint responses were not fabricated. Health and readiness could not be claimed at HTTP level without a running Laravel process.
