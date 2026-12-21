# Patient Portal Step 03.15 — IPD, Admission and Discharge Boundary

## Implemented

- Reused canonical Phase 12 IPD records: `inpatient_encounters`, `bed_allocations`, `inpatient_care_team_assignments`, `inpatient_treatment_plans`, `inpatient_transfer_requests`, `inpatient_discharge_plans`, `inpatient_discharges` and `inpatient_discharge_summaries`.
- Added `PatientAdmissionController` with verified patient/guardian scope, tenant isolation and read-only admission, location, care-team, care-plan, transfer, discharge and billing boundaries.
- Added idempotent, reviewable portal request tables for non-urgent service requests and meal requests. These requests cannot change a bed, medication, clinical order or discharge state.
- Added patient routes for admission overview/current/history/details, location, care team, care summary, care plan, medications, transfers, discharge and billing, plus meal/service request collections and submissions.
- Added patient portal pages for admissions, current admission, admission history, radiology navigation, visitor information, transfers, meals, non-urgent services, discharge, follow-up and billing foundations.
- Kept radiology image grants separate from report release. The portal does not proxy PACS or expose DICOM data without a study-scoped viewer session.

## Safety boundaries

- Admission requests, reservations and planned encounters are not presented as active hospitalization.
- Current ward/room/bed is read only and comes only from an active canonical bed allocation.
- Planned transfers do not change current location. Transfer history exposes only authorized status and reason fields.
- Staff medication orders are not labeled as administered. Inpatient medication display remains unavailable until the canonical eMAR/release service publishes a patient-authorized record.
- Meal requests are not automatically accepted and must be reviewed against diet, fasting, allergy and texture/swallow rules.
- Service requests are explicitly non-urgent. They are not nurse-call, emergency or clinical escalation channels.
- A discharge plan, billing result, patient acknowledgment or released summary cannot authorize clinical discharge.
- No patient names, ward locations, clinical diagnoses, medication details or balances are broadcast as realtime payloads.

## API inventory

All routes are under `/api/v1` and the existing authenticated web/Sanctum group:

`GET /patient/admissions/overview`, `/current`, `/history`, `/patient/admissions/{id}`, `/location`, `/care-team`, `/care-summary`, `/care-plan`, `/medications`, `/transfers`, `/discharge`, `/billing`, `/service-requests`, `/meal-requests`; `POST /patient/admissions/{id}/service-requests`; `POST /patient/admissions/{id}/meal-requests`.

## Verification status

- **PASS** — PHP syntax checks for `PatientAdmissionController.php`, `PatientRadiologyController.php` and `routes/api.php`.
- **PASS** — Route and controller source uses the verified `PatientPortalScope` rather than client-supplied patient identity.
- **PASS** — Frontend pages contain honest empty/unavailable states and do not seed fictional admissions, beds or clinical facts.
- **PASS** — `PATH=/usr/local/opt/php/bin:$PATH vendor/bin/phpunit` completed with `OK (1 test, 1 assertion)`.
- **PASS** — `npm run typecheck && npm run build` completed; 59 patient-portal routes compiled.
- **PASS** — Local HTTP smoke: admission/radiology portal pages returned `200`; protected unauthenticated admission/radiology API routes returned `302` to login.
- **BLOCKED** — Local PostgreSQL migration application was attempted but the sandbox denied the local PostgreSQL socket (`Operation not permitted`). Migration `0043_phase37_patient_ipd_portal_requests.sql` is present but must be applied through the project’s approved database runner.
- **BLOCKED** — The environment has no verified patient portal account, link, inpatient encounter, released care content, active bed allocation, discharge summary or billing release.
- **BLOCKED** — No verified Redis queue/event, Reverb private channel, document/PDF service or patient-authorized eMAR release was available for this step.
- **NOT RUN** — Authenticated browser E2E, actual PostgreSQL concurrency tests, DICOM/PACS tests, PDF visual inspection, Reverb reconnect tests, clinical governance review and full responsive/accessibility matrix.

## Production readiness

NO-GO until the migration is applied, synthetic authorized fixtures are created in a designated test database, and authorization, clinical-safety, security, PostgreSQL, Redis, Reverb, PDF and browser tests pass. No fictional admission data should be inserted into real patient accounts to make the empty states disappear.
