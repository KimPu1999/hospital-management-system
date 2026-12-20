# Security Defect Register

- SEC-001 — No Platform Admin Security Center route/API: fixed with `/security` and authenticated `/api/v1/platform/security/overview`.
- SEC-002 — Existing SecurityController returned empty metrics: platform overview now reads guarded persisted security counts without exposing raw security payloads.
- SEC-003 — Encryption, vulnerability, and detection-rule evidence registries are absent: explicitly reported not verified/not configured.
- SEC-004 — Full browser security workflow tooling unavailable: not verified; no fabricated security test result.
