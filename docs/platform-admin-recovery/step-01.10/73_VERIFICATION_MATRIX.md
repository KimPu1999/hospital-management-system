# Verification matrix

| Feature | Status | Evidence | Blocker |
|---|---|---|---|
| Platform analytics overview | PASS | Guarded API, source-backed counts, typecheck/build | Authenticated runtime test |
| Date range | PASS | ISO/UTC/range validation in controller | Boundary runtime tests |
| Organization/tenant/hospital trends | PASS | PostgreSQL created_at queries | Runtime data verification |
| Subscription status distribution | PARTIAL | tenant_subscriptions source | Lifecycle event history |
| SaaS finance/MRR/ARR | NO-GO | No authoritative platform ledger | Financial source and finance review |
| DAU/WAU/MAU/module adoption | NO-GO | No approved usage telemetry | Event model and privacy review |
| Reports/exports/schedules | NO-GO | No report service | Generation/storage/authorization stack |
| Tenant isolation | NOT VERIFIED | Platform guard source | Two-tenant negative tests |
| Browser E2E | BLOCKED | Browser unavailable | Browser automation |
| Production readiness | NO-GO | Missing reporting infrastructure | Full analytics/reporting implementation |
