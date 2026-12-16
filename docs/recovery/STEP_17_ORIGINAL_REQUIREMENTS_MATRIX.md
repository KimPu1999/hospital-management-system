# Original Requirements Matrix

| Scope | Source evidence | Current status |
|---|---|---|
| Laravel foundation | `backend/`, `backend/composer.json` | PARTIAL; runtime blocked |
| Web applications | `frontend/`, `platform-admin/`, `patient-portal/` | PASS build/typecheck |
| PostgreSQL schema | 32 migration files | NOT VERIFIED against live DB |
| API | `backend/routes/api.php`, 210 declarations | NOT VERIFIED at runtime |
| Mobile | `mobile/` shared core and three entrypoints | BLOCKED; Flutter unavailable |
| Native startup | `Makefile`, `scripts/` | PARTIAL; prerequisites blocked |
| Security/clinical/financial | source and prior reports | NOT VERIFIED end-to-end |
