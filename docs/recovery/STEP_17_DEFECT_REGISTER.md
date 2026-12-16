# Defect Register

| ID | Priority | Defect | Fix/evidence | Status |
|---|---|---|---|---|
| D-17-001 | P1 | Managed frontend process could remain without a PID file and `make stop` could not discover it | `scripts/dev-common.sh` now adopts only a verified process on the configured service port | FIXED / syntax verified |
| D-17-002 | P1 | Stale `.next` webpack chunks caused `Cannot find module './5611.js'` | Generated cache rebuilt; `/` and `/login` returned HTTP 200 | FIXED |
| D-17-003 | P1 | CI installed root Composer manifest and omitted two web applications | `.github/workflows/ci.yml` now uses `backend` and loops all web apps | FIXED / not executed locally |
| D-17-004 | P0 | Full backend runtime unavailable | Requires dependency installation and services | BLOCKED |
