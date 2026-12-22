# MEDICORE Patient Mobile App — Step 04.06 Hospital Directory

## Scope

This step adds a patient-facing directory projection over the existing
canonical hospital, branch, department, specialty, and service tables. It does
not create mobile-only clinical data or grant access to a hospital context.

## Requirements traceability

| Requirement | Implementation | Status |
|---|---|---|
| Published-only hospital records | `directory_publications` with `status=published`; all directory joins require a published hospital and active tenant | PASS |
| Hospital/branch/department/service hierarchy | `PatientDirectoryController` reads canonical organization tables and publication rows | PASS |
| Search and bounded pagination | `GET /directory/hospitals` validates search/filter inputs and caps `per_page` at 50 | PASS |
| English/Myanmar search | PostgreSQL `ILIKE` covers canonical and published Myanmar fields without replacing source text | PASS |
| Safe profile fields | Controller returns an explicit allowlist for branding, address, contacts, schedule, emergency and services | PASS |
| Native directions and phone handoff | Flutter directory validates API-provided coordinates/phone values and uses `url_launcher` only after user action | PASS (build not run) |
| Favorites | Account-scoped, idempotent favorite table and protected API routes | PASS (runtime not run) |
| Recently viewed | Account-scoped bounded history; no patient location or clinical data stored | PASS (runtime not run) |
| Context separation | Directory IDs are never accepted as clinical authorization or context grants | PASS |
| Redis/Reverb invalidation | No publication write workflow was available in the audited repository; short-lived public cache/realtime invalidation is not claimed | NOT IMPLEMENTED |

## API

- `GET /api/v1/directory/hospitals`
- `GET /api/v1/directory/hospitals/{hospitalId}`
- `GET /api/v1/directory/hospitals/{hospitalId}/branches`
- `GET /api/v1/directory/hospitals/{hospitalId}/departments`
- `GET /api/v1/directory/hospitals/{hospitalId}/contacts`
- `GET /api/v1/directory/hospitals/{hospitalId}/schedules`
- `GET /api/v1/directory/hospitals/{hospitalId}/emergency`
- `GET /api/v1/directory/branches/{branchId}`
- `GET /api/v1/directory/departments/{departmentId}`
- `GET /api/v1/directory/specialties`
- `GET /api/v1/directory/services`
- `GET/PUT/DELETE /api/v1/patient/hospitals/favorites[/{hospitalId}]`
- `GET/POST/DELETE /api/v1/patient/hospitals/recent`

## Verification

- PHP lint: PASS for controller, routes, and existing public portal controller.
- Laravel route registration: PASS for all Step 04.06 directory routes.
- SQL migration: PASS; additive `0050_phase46_patient_hospital_directory.sql` applied to the configured local PostgreSQL database.
- `git diff --check`: PASS.
- Flutter/Dart analyze, package resolution, Android/iOS build, screenshots and native device testing: NOT RUN; Flutter/Dart SDK is not installed in this environment.
- Live directory response: NOT VERIFIED with a published hospital because the local database has no publication fixture; the API is intentionally expected to return an empty list until an authorized publication exists.

## Release decision

NO-GO for production release until Flutter builds, native handoff tests, a
controlled published-directory fixture, publication approval workflow,
Redis/Reverb invalidation, and multi-tenant integration tests are verified.
