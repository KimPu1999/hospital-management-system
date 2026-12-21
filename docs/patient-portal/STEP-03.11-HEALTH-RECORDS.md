# MEDICORE Patient Portal — Step 03.11 Health Records

## Scope implemented

This step adds a release-gated patient health-record API over the canonical `encounters`, EHR longitudinal tables, inpatient tables, clinical document versions and patient portal authorization tables. It does not create a duplicate patient, encounter or document store.

- Explicit `clinical_record_releases` and release history tables.
- Released-only overview, OPD/IPD history and details, discharge summaries, consultation summaries, diagnoses, problems, allergies, chronic conditions, treatment plans, immunizations, procedures, documents and timeline projections.
- Allergy responses distinguish an empty result as `unknown_or_not_recorded`; they do not label it “no known allergies”.
- Correction-request foundation stores a separate portal request and never edits a signed clinical record.
- Export-request foundation persists an authorized request but does not claim a generated PDF until a configured worker produces one.
- Medical document metadata is protected. Preview/download return an explicit unavailable response until private streaming is connected to the approved file service; raw storage paths are never exposed.
- Health Records and Medical History pages use the release-gated API and show honest empty/unavailable states.

## Routes

Patient routes are under `/api/v1`, protected by Sanctum and tenant context:

`/patient/health-records/overview`, `/patient/health-records/timeline`, `/patient/health-records/opd`, `/patient/health-records/opd/{id}`, `/patient/health-records/ipd`, `/patient/health-records/ipd/{id}`, `/patient/health-records/discharge/{id}`, `/patient/health-records/consultations/{id}`, `/patient/health-records/{diagnoses|problems|allergies|chronic-conditions|treatments|immunizations|procedures}`, `/patient/health-records/documents`, `/patient/health-records/documents/{id}`, `/patient/health-records/documents/{id}/{preview|download}`, `/patient/health-records/exports`, `/patient/health-records/exports/{id}`, and `/patient/health-records/correction-requests`.

## Data and security decisions

- Every resource is scoped by tenant, verified portal linkage, patient identity, source record and explicit release row.
- Unreleased, restricted, withdrawn and entered-in-error records are not included in patient projections.
- Timeline data uses clinical `starts_at`/`effective_at` where present and does not replace unknown dates with the current date.
- Realtime health-record events are not broadcast with diagnoses, allergies, note content or document URLs. This step has no claim of live Reverb delivery.
- Patient correction requests are separate records with staff review semantics; portal users cannot mutate diagnoses, allergies, procedures or signed notes.

## Verification

| Check | Status | Evidence |
|---|---|---|
| PHP lint | PASS | Changed controller and routes linted |
| PostgreSQL migration | PASS | `0039_phase34_patient_queue_health_records.sql` and `0040_phase34_queue_active_uniqueness.sql` are recorded in the ledger |
| Unauthenticated JSON boundary | PASS | Overview smoke request returns `401` with `Accept: application/json` |
| Actual released records | BLOCKED | Database has 0 verified portal accounts, 0 encounters and 0 released clinical records |
| PDF preview/download | BLOCKED | Private medical-document streaming/file-service integration is not configured |
| Redis/Reverb | NOT RUN | No authenticated record and release event workflow was available |
| Browser E2E/accessibility | NOT RUN | No browser test session was available |

## Clinical governance blockers

The release policy, field-level restrictions, clinical amendment workflow, PDF renderer/font selection, retention policy and jurisdiction-specific patient-access rules require hospital/privacy/clinical governance approval before production use. This implementation therefore remains a foundation and is not a production-readiness claim.
