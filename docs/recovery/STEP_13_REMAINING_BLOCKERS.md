# Phase 13 remaining blockers

1. Install Composer dependencies and boot Laravel before trusting runtime security results.
2. Apply Phase 13 SQL only through the approved migration process and verify triggers/indexes.
3. Install and verify PostgreSQL/Redis/Reverb/MinIO runtime security controls.
4. Complete RBAC/ABAC, clinical privilege, MFA, guardian, break-glass, and patient privacy policies.
5. Run authenticated cross-tenant/hospital/branch/department negative tests with synthetic fixtures.
6. Perform independent security, clinical, privacy, and operational review before production use.

Phase 14 must not begin until these blockers are addressed.
