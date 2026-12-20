# Verification Matrix

| Feature | Evidence | Status | Blocker |
|---|---|---|---|
| Settings Overview | `/settings` HTTP 200; build passed | PASS | Browser not verified |
| Settings API | Authenticated HTTP 200 | PASS | Read-only overview |
| Tenant/hospital/branch settings | Schema-guarded persisted counts | PASS | No effective inheritance |
| Integration registry | Connection/payment/webhook/FHIR/PACS counts | PASS | Aggregate only |
| Provider health/credentials | Explicit not verified | NOT VERIFIED | No provider probes/credential metadata |
| Version/approval/publication/rollback | Explicit not configured | NOT IMPLEMENTED | Missing typed settings service |
| Payment/FHIR/PACS/storage tests | No providers executed | NOT VERIFIED | Approved endpoints/credentials unavailable |
