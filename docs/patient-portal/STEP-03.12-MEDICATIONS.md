# MEDICORE Patient Portal — Step 03.12 Medications

## Implementation status

Implemented as a patient-scoped, read-only medication boundary over the canonical prescription and pharmacy tables. Clinical prescribing, medication products, dispensing, inventory and eMAR remain authoritative; the portal does not duplicate or mutate them.

The following patient-originated support tables were added in `0041_phase35_patient_medications_laboratory.sql`:

- `patient_medication_reminder_preferences`
- `patient_medication_logs`
- `patient_medication_log_corrections`
- `patient_medication_refill_requests`
- `patient_secure_qr_tokens`

All medication reads require an active verified `PatientPortalScope` and a released `clinical_record_releases` row with `resource_type = prescription`. Active display also requires a signed, non-cancelled prescription and active lifecycle filters. Dispensing is never treated as proof that a medicine was taken.

## API boundary

Implemented under `/api/v1`:

- `GET /patient/medications/overview`
- `GET /patient/medications/current`
- `GET /patient/medications/{id}`
- `GET /patient/medications/schedule`
- `GET|PUT /patient/medications/reminder-preferences`
- `GET|POST /patient/medications/log`
- `POST /patient/medications/log/{id}/corrections`
- `GET /patient/medications/adherence`
- `GET /patient/medications/refills`
- `GET /patient/medications/refills/{id}`
- `GET /patient/prescriptions`, `/history`, `/{id}`
- `GET /patient/prescriptions/{id}/refill-eligibility`
- `POST /patient/prescriptions/{id}/refill-requests`
- `GET /patient/prescriptions/{id}/document|download|qr`
- `GET /patient/pharmacy/orders|/{id}`

Reminder preferences do not prove administration. Patient medication logs are statements only and never write to eMAR. Refill requests are idempotent and separate from prescription, dispensing, stock and payment workflows. QR responses contain an opaque short-lived token; the database stores only its SHA-256 digest.

Structured schedules, adherence percentages and private PDF streaming remain explicitly unavailable when the required verified source/service is not published.

## Verification

- PASS — SQL migration applied to the local PostgreSQL ledger.
- PASS — PHP syntax lint for controller and routes.
- PASS — frontend routes compile/typecheck/build.
- BLOCKED — no connected patient portal account, verified link, released prescription or live patient medication data exists in this environment.
- NOT RUN — authenticated patient E2E, eMAR integration, reminder delivery, pharmacy staff workflow, PDF streaming and production QR verification.

No mock prescription, medication, dose, adherence or refill data was seeded.
