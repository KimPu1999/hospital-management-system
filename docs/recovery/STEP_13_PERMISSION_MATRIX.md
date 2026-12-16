# Phase 13 permission matrix

| Area | Current enforcement | Status |
|---|---|---|
| Authentication | Sanctum, account status, throttling | Partial; runtime blocked |
| Tenant context | Membership and active-tenant checks | Source PASS; runtime blocked |
| Hospital/branch context | Membership and tenant ownership checks | Source PASS; runtime blocked |
| Clinical permissions | No complete policy registry enforcement | Not verified |
| Admin role changes | Existing route foundations only | Not implemented |
| Audit access | Existing security routes/boundaries | Not verified |
