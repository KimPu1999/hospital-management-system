# Verification Matrix

| Feature | Evidence | Status | Remaining blocker |
|---|---|---|---|
| Laravel liveness | `/api/v1/health` 200 | PASS | None for minimal liveness |
| Laravel readiness | `/api/v1/ready` 200; DB/Redis true | PASS | Other dependencies not included |
| System overview API | authenticated Sanctum session returned HTTP 200; overall degraded with explicit service states | PASS | Independent collectors/workflows remain unavailable |
| System Health UI | `/system-health` 200; build passed | PASS | Browser workflow not verified |
| PostgreSQL/Redis probes | live readiness + code path | PASS | No historical telemetry |
| Queue/scheduler/Reverb/storage | explicit boundary states | NOT IMPLEMENTED | Missing collectors/probes |
| Alerts/incidents/backups | explicit boundary states | NOT IMPLEMENTED | Missing workflows/evidence |
