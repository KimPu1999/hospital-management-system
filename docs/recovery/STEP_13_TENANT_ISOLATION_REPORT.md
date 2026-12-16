# Phase 13 tenant isolation

Central middleware validates authenticated active membership against active tenants and resolves a single membership or an explicitly authorized `X-Tenant-ID`. Invalid/missing/multi-tenant context is rejected. Frontends attach selected context headers. Runtime cross-tenant tests: **BLOCKED**.
