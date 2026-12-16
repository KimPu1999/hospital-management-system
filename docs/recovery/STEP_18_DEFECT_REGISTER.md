# Phase 18 Defect Register

| ID | Severity | Defect | Fix | Status |
|---|---|---|---|---|
| S18-001 | P1 | `make stop` missed direct `next start`/`next-server` without PID file | Added verified port/cwd adoption and npm-parent shutdown | VERIFIED |
| S18-002 | P1 | Port 3000 remained occupied after child-only shutdown | Stop verified npm parent and child process | VERIFIED |
| S18-003 | P1 | Full stack cannot start without Laravel vendor | Composer install attempted; Packagist timeout | BLOCKED |
| S18-004 | P2 | Frontend `.next` cache can be invalidated by concurrent build/dev operations | Clean rebuild procedure documented; do not run build and dev concurrently | MITIGATED |
