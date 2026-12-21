# MEDICORE Patient Portal — Step 03.10 OPD Queue

## Scope implemented

This step adds a patient-facing boundary over the existing `appointments`, `appointment_check_ins`, `queue_definitions`, `queue_sequences`, `queue_entries`, and `queue_status_history` tables. Patient requests remain pending until authorized hospital staff approve them.

- Patient queue eligibility, idempotent check-in requests and check-in status.
- Opaque appointment QR credentials stored as SHA-256 digests with expiry, revocation and replay protection.
- Staff QR verification, check-in approval/rejection, walk-in token issuance and guarded call/recall/miss/requeue/transfer transitions.
- Personal active queue, details, position and history endpoints. Position is calculated from authoritative queue ordering; waiting estimates are explicitly unavailable until capacity/throughput data is configured.
- Private patient queue broadcast channel with minimal after-commit invalidation events.
- Responsive Queue Status page with bounded authenticated fallback refresh.

## Routes

Patient routes are under `/api/v1` and require Sanctum authentication plus tenant context:

`/patient/appointments/{id}/check-in/eligibility`, `/patient/appointments/{id}/check-ins`, `/patient/appointments/{id}/check-in`, `/patient/appointments/{id}/qr`, `/patient/appointments/{id}/qr/refresh`, `/patient/queue/active`, `/patient/queue/{id}`, `/patient/queue/{id}/status`, `/patient/queue/{id}/history`, `/patient/queue-history`.

Staff routes are scoped to the real hospital resource and require a hospital role assignment:

`/hospital/appointment-qr/verify`, `/hospital/check-ins/{id}/approve`, `/hospital/check-ins/{id}/reject`, `/hospital/opd/queue/walk-ins`, `/hospital/opd/queue/{id}/{call|recall|miss|requeue|transfer}`.

## Data and security decisions

- No patient or queue fixtures were seeded.
- Patient authorization is resolved from verified active portal links; client-supplied patient/hospital identifiers are not trusted.
- A digital request does not set the appointment to checked-in or issue a token until staff approval.
- QR payloads contain only an opaque random credential. Raw credentials are never persisted or logged.
- Queue sequence rows are locked for token allocation; `MAX(token)` is not used.
- Patients receive only their own queue projection and never the queue roster or other patient identifiers.
- Queue events broadcast only a resource-change signal on a private patient channel. Detailed data is fetched through the authorized API.

## Verification

| Check | Status | Evidence |
|---|---|---|
| PHP lint | PASS | Changed controllers, service, event and routes linted |
| Route registration | PASS | `php artisan route:list` shows queue and staff routes |
| PostgreSQL migration | PASS | `0039_phase34_patient_queue_health_records.sql` and `0040_phase34_queue_active_uniqueness.sql` recorded in `medicore_schema_migrations` |
| Unauthenticated JSON boundary | PASS | Queue, health-record and QR smoke requests return `401` with `Accept: application/json` |
| Authenticated patient E2E | BLOCKED | Database has 0 `patient_portal_accounts` and 0 appointments |
| Reverb delivery | NOT RUN | No authenticated patient and no live WebSocket workflow was available |
| Browser E2E | NOT RUN | No browser test session was available |

## Configuration

`MEDICORE_PATIENT_CHECKIN_LEAD_MINUTES` defaults to `1440` and `MEDICORE_PATIENT_CHECKIN_GRACE_MINUTES` defaults to `120`. These are operational check-in-window defaults, not a substitute for hospital policy review.

## Remaining production blockers

Hospital staff permissions need a reviewed permission matrix, queue waiting estimates need real operational capacity/throughput inputs, and notification delivery/Reverb/browser workflows need authenticated synthetic test fixtures.
