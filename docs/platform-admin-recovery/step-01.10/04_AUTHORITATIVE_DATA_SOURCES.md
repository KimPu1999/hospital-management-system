# Authoritative data sources

| Domain | Source | Status |
|---|---|---|
| Organizations/tenants/hospitals/branches/departments | Existing PostgreSQL tables | Available for counts/trends |
| Users | `users` | Available for counts/trends |
| Onboarding | `tenant_applications` | Available where table is configured |
| Subscription state | `tenant_subscriptions` | Available for status distribution |
| SaaS revenue/invoices/payments | No separate platform SaaS ledger verified | Unavailable |
| User/module activity | No approved privacy-preserving telemetry verified | Unavailable |
| Historical uptime/support | No historical monitoring/support aggregate verified | Unavailable |
