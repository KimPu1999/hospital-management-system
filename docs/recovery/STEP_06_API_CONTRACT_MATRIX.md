# MEDICORE Recovery Step 06 — API Contract Matrix

Implemented contract subset is documented in [docs/api/openapi.yaml](../api/openapi.yaml). Frontends currently default to `/api/v1`; backend route registration uses Laravel's API routing and requires runtime verification.

Unverified: full request schemas, pagination links, Sanctum token flow, tenant context middleware, error rendering, and all generic module routes.

