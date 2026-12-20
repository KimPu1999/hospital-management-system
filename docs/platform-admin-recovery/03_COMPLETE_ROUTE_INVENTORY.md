# Complete Route Inventory

## Frontend

Routes discovered under `platform-admin/app`: `/`, `/login`, `/dashboard`, `/tenants`, `/hospitals`, `/organizations`, `/tenant-applications`.

## Backend platform API

- `GET /api/v1/platform/dashboard`
- `GET|POST /api/v1/platform/tenants`
- `GET|PATCH /api/v1/platform/tenants/{id}`
- `GET|POST /api/v1/platform/organizations`
- `GET|PATCH /api/v1/platform/organizations/{id}`
- `GET|POST /api/v1/platform/hospitals`
- `GET|PATCH /api/v1/platform/hospitals/{id}`
- `GET|POST /api/v1/platform/branches`
- `GET|PATCH /api/v1/platform/branches/{id}`
- `GET /api/v1/platform/security-events`
- `GET /api/v1/platform/audit-logs`

All platform routes require Sanctum authentication and the `platform_administrator` role. Full authorization and persistence coverage remains NOT VERIFIED.
