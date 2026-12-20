# Dashboard Data Audit

Dashboard cards are populated by `PlatformAdminController::dashboard()` from tenants, organizations, hospitals, branches, subscriptions, applications, support tickets, reliability incidents and security events. The values are not hardcoded. Revenue, invoice balances, module adoption, service health and historical charts are not present; those metrics are NOT IMPLEMENTED rather than shown as zero.
