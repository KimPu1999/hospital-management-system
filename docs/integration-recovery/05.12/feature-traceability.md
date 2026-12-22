# Step 05.01–05.12 feature traceability

Status vocabulary: `PASS` means the stated check ran and passed; `PARTIAL` means only the stated boundary was verified; `BLOCKED` means a required runtime/dependency was unavailable; `NOT RUN` means no evidence was collected; `NOT CONFIGURED` means a required integration does not exist or has no approved configuration.

| Recovery step | Scope | Source/build evidence | Runtime status | Release conclusion |
|---|---|---|---|---|
| 05.01 | Repository and system connection | Laravel/Next/mobile structure, scripts, env boundaries, and reports present | API, DB, Redis, web, and Reverb unavailable | **PARTIAL / BLOCKED** |
| 05.02 | Platform administration | Platform routes, authorization boundaries, security pages, and build present | Platform login, tenant CRUD, audit, and isolation matrix not executable | **PARTIAL / BLOCKED** |
| 05.03 | Hospital and branch integration | Hospital website and tenant/hospital/branch context code present | PostgreSQL membership/branch fixture tests not executable | **PARTIAL / BLOCKED** |
| 05.04 | Authentication and patient identity | Sanctum/session boundaries, verified patient link checks, and fail-closed behavior present | Login, MFA, reset, revocation, and identity-link E2E not executable; MFA challenge is not configured | **PARTIAL / BLOCKED** |
| 05.05 | Patient portal and mobile | Patient portal routes/API client and three Flutter app directories present | Portal data and Flutter identity authorization not executable; Flutter unavailable | **PARTIAL / BLOCKED** |
| 05.06 | Appointments and OPD | Appointment/queue source paths and patient queue realtime subscription present | Cross-tenant booking, idempotency, queue transitions, and websocket delivery not executable | **PARTIAL / BLOCKED** |
| 05.07 | Clinical systems | Clinical/EHR, records, prescription, laboratory, radiology, IPD source paths present | Release-state, clinician authorization, result visibility, and clinical audit tests not executable | **PARTIAL / BLOCKED** |
| 05.08 | Finance and payments | Billing/payment/accounting source paths and security boundaries present | Provider sandbox, webhook signatures, ledger/reconciliation, refunds, and receipt flow not executable; providers disabled | **PARTIAL / BLOCKED** |
| 05.09 | Realtime and communications | Native Reverb clients, private channel checks, queue subscription, reconnect state present | Reverb, Redis, queue worker, outbox, notifications, and message delivery not executable; dispatcher not configured | **PARTIAL / BLOCKED / NOT CONFIGURED** |
| 05.10 | UI/UX and performance | All three Next production builds and typechecks pass; route shells compile | Browser navigation, responsive/a11y audit, Core Web Vitals, and measured latency not run | **PASS source/build; NOT RUN runtime** |
| 05.11 | Security and privacy | MFA fail-closed boundary, session revocation, file authorization, headers/CSP, compose secret hardening, audit migration, CI audit job | DB migration, dependency advisory, malware scanner, backup restore, mobile, live headers, and full object matrix blocked | **PARTIAL / BLOCKED** |
| 05.12 | End-to-end release verification | Evidence package and release gates produced; source checks pass | Mandatory integrated workflows unavailable | **NO-GO** |

## Cross-application workflow matrix

| Workflow | Required path | Required assertions | Current result |
|---|---|---|---|
| A | Platform admin creates/approves hospital and assigns admin | Tenant context, role, audit event, no cross-tenant read | **BLOCKED** — needs API + PostgreSQL |
| B | Hospital staff signs in and creates patient identity | User, patient profile, canonical MPI, MRN, hospital link, portal status | **BLOCKED** — needs DB fixtures and auth runtime |
| C | Verified patient signs in to portal | Sanctum session, active verified link, exact tenant/hospital scope, no data before authorization | **BLOCKED** — needs API + DB + browser |
| D | Staff schedules appointment and patient sees it | Authorization, appointment state, queue/event scope, audit | **BLOCKED** — needs DB + queue/Reverb |
| E | Clinician releases clinical result/prescription | Release state, consent/privacy, patient-only visibility, audit | **BLOCKED** — needs DB + role fixtures |
| F | Billing creates invoice/payment/receipt | Ledger consistency, idempotency, signed provider result, no duplicate receipt | **BLOCKED / NOT CONFIGURED** — provider sandbox unavailable |
| G | Notification/message/realtime event delivered | Outbox durability, retry, recipient isolation, reconnect behavior | **BLOCKED / NOT CONFIGURED** — Redis/Reverb/dispatcher unavailable |
| H | Flutter patient flow uses same identity boundary | Token storage, patient scope, revocation, denied unauthorized account | **NOT RUN** — Flutter unavailable |

## Required synthetic identities for staging

The staging run must use synthetic identities only:

- Hospital A / Branch A1: active platform administrator, hospital administrator, clinician, billing user, and verified development patient.
- Hospital B / Branch B1: equivalent users and a second patient.
- Negative cases: unverified patient, suspended user, revoked session, wrong hospital, wrong branch, guardian without authorization, and cross-tenant object identifier.

The verified development patient must be created by the existing local/testing-only seeder and must include the user, patient profile, canonical MPI identity, hospital MRN, active portal link, verification state, hospital context, and patient role. Real patient accounts must never be automatically verified.

## Canonical route/service/data map

The following is the executable contract map observed in `backend/routes/api.php` and the Next.js route trees. It is deliberately a map of confirmed source paths, not a claim that the runtime behavior passed. Table names are the primary domain relationships expected by the controllers; the database-backed assertion remains pending until PostgreSQL is available.

| Feature | Target screen | API route family | Controller/service boundary | Primary data relationships | Permission boundary | Test/evidence |
|---|---|---|---|---|---|---|
| Authentication/context | `/login`, `/mfa/*` | `/api/v1/auth/login`, `/auth/me`, `/auth/contexts`, `/auth/logout` | `AuthController`, `TenantContextController`, Sanctum/revoked-session middleware | `users`, roles, tenant/hospital memberships, sessions, MFA settings | authenticated account, active membership, MFA where required | `SecurityHeadersTest`; live login **BLOCKED** |
| Platform administration | platform `/workspace`, `/hospitals`, `/branches`, `/users`, `/security` | `/api/v1/platform/*`, resource families for organizations/hospitals/branches/audit | `PlatformAdminController` and resource controllers | organizations, tenants, hospitals, branches, users, audit/security events | platform-admin role and tenant context | typecheck/build **PASS**; CRUD/isolation **BLOCKED** |
| Hospital/branch operations | hospital `/dashboard`, `/patients`, `/doctors`, `/appointments` | `/api/v1/organizations`, `/hospitals`, `/branches`, `/departments`, `/doctors`, `/patients` | resource controllers plus tenant-context middleware | tenants, hospitals, branches, departments, users, patients, registrations | hospital/branch membership and resource permission | source/routes present; PostgreSQL matrix **BLOCKED** |
| Patient identity and portal access | portal `/login`, `/dashboard`, `/profile`, `/family` | `/api/v1/patient-portal/*`, `/patient/hospital-contexts`, `/patient/notification-capabilities` | `PatientPortalController`, patient scope/link resolution | users, patients, canonical identities, MRNs/registrations, portal accounts/links, verification, consents/guardians | active portal account + active verified link + authorized hospital context | fail-closed source boundary **PASS**; live identity **BLOCKED** |
| Directory | portal `/hospitals`, `/doctors`, `/services` | `/directory/hospitals`, `/directory/branches`, public directory resource families | `PatientDirectoryController` | hospitals, branches, departments, practitioners, services, favorites/recent | public directory vs patient-scoped favorites | route registration **PASS**; data query **BLOCKED** |
| Appointments and OPD queue | portal `/appointments`, `/queue-status`; hospital `/appointments`, `/opd` | `/appointments`, `/appointment-slots`, `/appointment-waitlists`, `/patient/appointments/*`, `/patient/queue/*`, `/hospital/opd/queue/*` | `AppointmentController`, `SchedulingController`, `PatientQueueController`, `HospitalQueueController` | appointments, slots, waitlists, queues, queue entries, encounters/check-ins | patient ownership; staff schedule/queue permission; hospital context | source race/idempotency fixes documented; DB/realtime **BLOCKED** |
| Clinical encounters and records | hospital `/ehr/*`, `/opd/encounters/*`; portal `/records`, `/medical-history` | `/encounters`, `/patient-portal/encounters`, patient released-record families | `ClinicalController`, `EhrController`, patient record controllers | encounters, clinical notes, diagnoses, observations, documents, release/audit state | clinician role and patient release/consent scope | source route map **PASS**; release visibility **BLOCKED** |
| Prescriptions/pharmacy | hospital `/pharmacy/*`; portal `/prescriptions`, `/medications/*` | `/prescriptions`, `/patient/prescriptions/*`, pharmacy resource families | `MedicationController`, `PatientMedicationController` | prescriptions, medications, dispensings, safety events, patient release links | prescriber/pharmacist permission; released patient prescription scope | route/build **PASS**; clinical/dispensing E2E **BLOCKED** |
| Laboratory | hospital `/laboratory/*`; portal `/laboratory*` | `/patient/laboratory/*`, laboratory resource/action families | `PatientLaboratoryController`, `LaboratoryController` | laboratory orders, specimens, results, reports, release/critical-event state | lab role; patient released-result scope | route/build **PASS**; LIMS/result release **BLOCKED** |
| Radiology/PACS | hospital `/radiology/*`; portal `/radiology*` | `/patient/radiology/*`, radiology resource families | `PatientRadiologyController`, radiology controllers | orders, studies, series, instances, reports, viewer sessions | radiology role; released report/study scope; viewer policy | route/build **PASS**; PACS/provider **NOT CONFIGURED/BLOCKED** |
| IPD/admissions | hospital `/ipd/*`, `/nursing/*`; portal `/admissions/*` | `/patient/admissions/*`, IPD/admission resource families | `PatientAdmissionController`, IPD/nursing controllers | admissions, wards, beds, care plans, transfers, meals, discharge, billing links | patient admission ownership; clinical staff permission | route/build **PASS**; live census/bed data **BLOCKED** |
| Billing/payments | hospital `/billing/*`, `/finance/*`; portal `/billing/*` | `/billing/*`, `/patient/billing/*` | `RevenueCycleController`, `PatientBillingController` | billing accounts, invoices, payments, receipts, deposits, insurance, ledger/audit | finance role; patient read/payment-intent scope | route/build **PASS**; provider/reconciliation **NOT CONFIGURED/BLOCKED** |
| Notifications/messaging/support | portal `/notifications`, `/messages`, `/support` | `/patient/notifications/*`, `/patient/conversations/*`, `/patient/support/*` | `PatientCommunicationsController`, `PatientSupportController` | notifications, preferences, conversations, messages, support tickets, consent | recipient ownership, consent/preferences, support role | route/build **PASS**; Redis/outbox delivery **BLOCKED / NOT CONFIGURED** |
| Telemedicine | portal `/telemedicine/*` | `/patient/telemedicine/*` | `PatientTelemedicineController` | telemedicine appointments, consent, waiting-room/session records | patient appointment ownership, consent, provider session policy | route/build **PASS**; provider runtime **NOT CONFIGURED/BLOCKED** |
| Realtime/security/file access | all authenticated apps | `/broadcasting/auth`, stored-file endpoints, private channels | channel authorizers, `StoredFileController`, security middleware | channel memberships, file metadata/access audits, security events | tenant/hospital/branch context, explicit file permission, active account | static/source **PASS**; Redis/Reverb/DB **BLOCKED** |
