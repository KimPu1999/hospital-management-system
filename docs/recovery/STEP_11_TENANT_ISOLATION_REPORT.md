# Phase 11 tenant isolation

Private channels use tenant and hospital identifiers, and authorization queries membership/role tables. Cross-tenant runtime tests are **BLOCKED** because Laravel and PostgreSQL-backed channel auth cannot run in the current environment.
