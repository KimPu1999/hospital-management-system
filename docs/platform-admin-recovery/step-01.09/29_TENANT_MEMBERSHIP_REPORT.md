# Tenant membership

The existing `user_tenant_memberships` table is used by the user details endpoint and active-workspace metric. Membership lifecycle states, approval, suspension and mutation APIs are not implemented. Tenant UUID predicates are server-side query predicates, not trusted frontend claims.
