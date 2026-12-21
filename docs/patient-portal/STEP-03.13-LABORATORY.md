# MEDICORE Patient Portal — Step 03.13 Laboratory

## Implementation status

Implemented as a patient-scoped read-only projection over the canonical LIMS tables. No duplicate laboratory order, observation or diagnostic-report system was created.

Orders require an explicit released `clinical_record_releases` row with `resource_type = laboratory_order`. Results require a final/verified LIMS observation and an explicit release with `resource_type = laboratory_observation`. Reports require a signed/released diagnostic report, a current report version and an explicit `laboratory_report` release. Corrected report versions therefore resolve through the current released version rather than an old link.

## API boundary

Implemented under `/api/v1`:

- `GET /patient/laboratory/overview`
- `GET /patient/laboratory/orders|/{id}|/{id}/tracking`
- `GET /patient/laboratory/results|/{id}`
- `GET /patient/laboratory/history`
- `GET /patient/laboratory/trends|/{testId}`
- `GET /patient/laboratory/reports|/{id}`
- `GET /patient/laboratory/reports/{id}/preview|download|qr`

Result payloads preserve typed numeric/text values, original source value, unit, method, interpretation flag and reference-interval snapshot. The portal does not invent reference ranges, diagnoses, critical thresholds or emergency alerts. Trend points are returned only for compatible released numeric observations with the same test, unit and method; otherwise the response says unavailable and returns no fabricated chart.

Report preview/download remains an explicit 503 until the private report streaming service is configured. QR responses are opaque short-lived tokens with a digest-only database record and no PHI.

## Verification

- PASS — SQL migration applied to the local PostgreSQL ledger.
- PASS — PHP syntax lint for controller and routes.
- PASS — frontend routes compile/typecheck/build.
- BLOCKED — no connected patient portal account, verified link, released laboratory order/result/report or live LIMS response exists in this environment.
- NOT RUN — authenticated patient E2E, analyzer/LIMS integration, corrected-report release workflow, PDF streaming, QR verifier, realtime delivery and browser visual QA.

No mock laboratory order, result, reference range, report or trend data was seeded.
