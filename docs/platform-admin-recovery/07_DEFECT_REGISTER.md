# Defect Register

| ID | Priority | Defect | Status |
|---|---|---|---|
| PA-001 | P1 | Platform Admin had no login page or client-side protected shell | FIXED |
| PA-002 | P1 | Platform shell displayed a hard-coded “Super Admin” identity | FIXED |
| PA-003 | P1 | Platform auth `/auth/me` and logout were unnecessarily inside tenant context middleware | FIXED |
| PA-004 | P1 | Unauthenticated non-JSON API requests failed with missing `login` route | FIXED — named JSON login route added |
| PA-005 | P2 | Platform data pages are read/search only and lack create/edit/archive workflows | OPEN |
| PA-006 | P2 | Platform navigation does not yet expose requested modules such as users, RBAC, subscriptions, billing, health and reports | OPEN |
| PA-007 | P2 | Dashboard has cards but no data-driven charts/date filters/drill-down | OPEN |
| PA-008 | P2 | Browser E2E, tenant-isolation negatives and database persistence verification are not executed | OPEN |
| PA-009 | P2 | External payment, Redis, Reverb, storage and backup health are not verified in this run | BLOCKED/NOT VERIFIED |
