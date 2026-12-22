# Step 05.12 staging verification and release runbook

This is a non-destructive order of operations. Do not use `migrate:fresh` and do not point a restore drill at production.

## 1. Prepare an isolated staging environment

1. Inject secrets through the deployment secret manager; do not commit `.env` values.
2. Start PostgreSQL, Redis, Laravel API, queue worker, scheduler, Reverb, and the three web applications on approved staging ports.
3. Confirm `/health` and `/ready` return healthy responses and that logs contain no credential or patient payload leakage.
4. Apply the existing additive migrations with the normal migration command and record the migration table before/after. Do not reset existing data.
5. Configure private storage, malware scanning, MFA provider/workflow, mail/SMS/push sandbox, and payment sandbox with test credentials only.

## 2. Seed synthetic test identities

Run the repository's local/testing-only development seeder after reviewing its output. Verify it is idempotent. The designated synthetic patient must have a user, patient profile, canonical MPI identity, hospital MRN, active verified portal link, authorized hospital context, and patient role. Never use the seeder to verify a real patient.

Create negative fixtures for unverified, inactive, suspended, revoked, wrong-hospital, wrong-branch, guardian-without-authorization, and cross-tenant accounts.

## 3. Execute the release matrix

Run the following in order and retain command output, API responses with synthetic identifiers redacted where necessary, database assertions, browser traces, mobile logs, and audit-event IDs:

1. Platform admin creates/approves Hospital A and Hospital B.
2. Hospital A creates a patient and staff records; verify Hospital B cannot list, read, edit, export, download, or subscribe to them.
3. Verify the synthetic patient can sign in only after the canonical link is active and verified; verify unauthorized variants receive 401/403 or the documented recovery state.
4. Create an appointment, check in, transition OPD queue state, and verify only authorized patient/staff channels receive minimum event metadata.
5. Create and release a clinical result/prescription; verify unreleased content is absent and released content is patient-scoped.
6. Create invoice/payment/receipt in provider sandbox; replay callbacks and verify idempotency, signatures, ledger balance, and no duplicate receipt.
7. Exercise notification/message/realtime retries, consent, unsubscribe, reconnect, and recipient isolation.
8. Run Flutter patient login, identity scope, records, notifications, token revocation, deep link, and offline/error-state checks.
9. Run browser keyboard/accessibility/responsive checks and capture performance baselines.
10. Run backup/restore acceptance criteria in an isolated environment.

## 4. Release and rollback decision

Release is **GO** only when every mandatory gate is PASS, all failures have an approved exception, and the clinical/privacy/finance/security/deployment owners sign the release record. Otherwise remain **NO-GO**.

On rollback, use the deployment system's version rollback and the documented additive migration rollback plan only after confirming compatibility. Do not delete patient/financial data to make a release pass. Disable provider egress and preserve audit evidence while investigating.

## Current login/access instructions

There is no valid live login instruction to provide from this run because the API, PostgreSQL, Redis, and web services are down. After staging is started, use the explicitly provisioned synthetic development credentials from the local secret environment, not credentials embedded in this report. If the patient portal shows “verified active patient identity required,” use the authorized hospital staff linking workflow and inspect the server-side identity/link status; do not bypass the recovery screen or mark a real account verified.
