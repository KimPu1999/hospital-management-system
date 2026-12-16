# MEDICORE Recovery Step 08 — API Contract Matrix

| Consumer | API base | Request behavior | Status |
|---|---|---|---|
| Hospital frontend | `NEXT_PUBLIC_API_URL` or `127.0.0.1:8000/api/v1` | JSON, credentials, CSRF for mutations | PASS source-level |
| Platform admin | Same | JSON, credentials, CSRF for mutations | PASS source-level |
| Patient portal | Same | JSON, credentials, CSRF for mutations | PASS source-level |
| Laravel API | `/api/v1` | Sanctum middleware for protected routes | NOT VERIFIED runtime |

The implemented subset is documented in [docs/api/openapi.yaml](../api/openapi.yaml). Full route parity remains incomplete.

