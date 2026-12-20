# Defect register

| ID | Severity | Finding | Fix/evidence |
|---|---|---|---|
| ANA-001 | High | Platform analytics page/API was absent. | Added `/platform/analytics/overview` and `/analytics`; lint/typecheck pass. |
| ANA-002 | High | Financial KPI source/definition was not authoritative. | MRR/ARR/revenue remain unavailable, not fabricated. |
| ANA-003 | High | Usage telemetry and module adoption source absent. | Usage boundary is explicit unavailable. |
| ANA-004 | Medium | Date ranges lacked a platform analytics contract. | Added ISO validation, UTC boundaries and 366-day limit. |
| ANA-005 | Critical | Authenticated analytics returned HTTP 500 because login/session routes lacked `web` middleware and the controller referenced `CarbonCarbonImmutable`. | Added session middleware to auth/platform groups, imported `CarbonImmutable`, and verified local admin login plus analytics HTTP 200. |
