# Phase 01 API Route Inventory

Laravel route inventory executed with `php artisan route:list`; output reports 16,778 routes. Versioned API is under `/api/v1`; Sanctum CSRF is `/sanctum/csrf-cookie`; health endpoints are `/api/v1/health` and `/api/v1/ready`.

Authentication smoke evidence: fresh CSRF returned 204; staff `/api/v1/auth/login` returned 200; patient `/api/v1/patient/auth/login` returned 200. Full per-route controller/service/policy/schema/test matrix is NOT VERIFIED and remains a Phase 02 API work item.
