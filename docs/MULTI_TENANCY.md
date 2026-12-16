# Multi-tenancy
Tenant, hospital, and branch IDs are modeled explicitly and indexed. Every domain query must resolve tenant context server-side and fail closed when context is absent. Cross-tenant access tests are required before development readiness.

