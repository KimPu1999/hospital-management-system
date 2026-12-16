# Phase 13 threat model

Assets: patient/clinical records, credentials/tokens, tenant membership, files, financial records, audit logs, queue payloads, Redis/Reverb/MinIO credentials.

Trust boundaries: browser/mobile to API, API to PostgreSQL, API/queue to Redis, API/Reverb to clients, API to private object storage, and operator/development host boundaries.

Key threats: cross-tenant access, privilege escalation, account takeover, CSRF/CORS misuse, token theft, malicious uploads, audit tampering, service exhaustion, and stale context state. Controls added in this phase reduce tenant/header trust, login brute force, browser header exposure, and audit mutation risk. Runtime validation remains blocked.
