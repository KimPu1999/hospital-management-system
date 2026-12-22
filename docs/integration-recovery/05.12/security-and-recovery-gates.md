# Security, privacy, recovery, and release gates

## Gate register

| Gate | Status | Evidence required before GO |
|---|---|---|
| Runtime availability | **BLOCKED** | API, PostgreSQL, Redis, Reverb, queue, scheduler, and all web apps healthy. |
| Authentication and MFA | **PARTIAL / BLOCKED** | Successful MFA enrollment/challenge/recovery; prove no session before MFA and revoke sessions after reset. |
| Patient identity | **PARTIAL / BLOCKED** | Synthetic verified patient passes; unverified, suspended, revoked, guardian, and cross-tenant accounts are denied. |
| Tenant/hospital/branch isolation | **BLOCKED** | A/B tenant and branch matrix across list/read/write/search/export/file/background/realtime. |
| Clinical release/privacy | **BLOCKED** | Only released records appear for authorized patient; clinician and patient audit evidence captured. |
| Finance/payment | **BLOCKED / NOT CONFIGURED** | Signed sandbox webhooks, idempotency, ledger balance, refund, receipt, and failure/replay tests. |
| Realtime/communications | **BLOCKED / NOT CONFIGURED** | Redis/Reverb/outbox delivery, retry, recipient isolation, reconnect, and notification consent tests. |
| Web UI/accessibility | **PASS build only / NOT RUN browser** | Browser smoke, keyboard/focus, responsive breakpoints, screen-reader checks, and security headers. |
| Performance/load | **NOT RUN** | Staging baseline for API p95/p99, page load/Core Web Vitals, queue latency, websocket fan-out, and DB pool behavior. |
| Security dependencies | **BLOCKED** | Composer/npm advisory audits from a networked CI runner with artifact retention. |
| Upload malware scanning | **NOT CONFIGURED** | Approved scanner, fail-closed status, quarantine, audit, and safe download test. |
| Database/migrations | **BLOCKED** | Apply additive migrations in staging, verify schema/indexes/triggers, then run rollback/recovery plan where safe. |
| Backup/restore | **BLOCKED** | Encrypted backup, isolated restore, tenant/audit/file integrity, observed RPO/RTO, and outbound integrations disabled during restore. |
| Mobile | **NOT RUN** | Flutter analyze/test, Android/iOS builds, secure token storage, deep links, revocation, and patient-scope tests. |
| Deployment/TLS/monitoring | **BLOCKED** | TLS/HSTS, secret injection, health/readiness, logs/metrics/traces, alerts, queue workers, and rollback rehearsal. |
| Organizational approval | **NOT CONFIGURED** | Clinical, privacy/legal, finance/payment, security, operations, and deployment owners sign the release record. |

## Security changes already present from 05.11

- Browser and patient portal MFA-required accounts fail closed before session creation.
- Password changes/resets revoke other sessions and rotate the current session where applicable.
- Stored-file access checks exact tenant/hospital/branch context, ownership or explicit permission, and audit denials.
- API responses use private/no-store behavior; the three Next apps add CSP and baseline security headers.
- Compose no longer embeds database/MinIO credentials.
- File access audit append-only migration `backend/database/migrations/0052_phase_security_file_audit_append_only.sql` is additive but **not applied** in this environment.
- CI contains dependency audit steps, but those steps were not executed successfully here because advisory hosts were unreachable.

Full findings and residual risks remain in [`docs/integration/05.11-security-privacy-audit-report.md`](../../integration/05.11-security-privacy-audit-report.md).

## Backup and restore acceptance criteria

The restore drill must be performed against an isolated staging target, never against the source database:

1. Create an encrypted backup of PostgreSQL and private object storage with secrets stored outside the artifact.
2. Restore to an isolated network with payment, email, SMS, push, PACS, and webhook egress disabled.
3. Verify migration/schema version, tenant count, synthetic patient identity links, audit append-only behavior, private file access, and no cross-tenant rows.
4. Record observed backup time, restore time, RPO, RTO, checksum results, and operator identity.
5. Destroy the isolated restore according to the approved retention policy after evidence capture.

No restore was performed for this Step 05.12 run.
