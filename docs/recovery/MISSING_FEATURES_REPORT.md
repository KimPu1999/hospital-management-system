# MEDICORE Missing Features Report

The repository contains route/page foundations for the clinical, operational, platform, and patient modules, but many actions intentionally return explicit `503` boundary responses until authoritative services and records are connected. This is safer than fabricating admissions, triage, clinical results, billing, inventory, or financial data.

Highest-priority missing implementations: authoritative CRUD services for IPD/OPD/emergency/EHR, appointment conflict handling, laboratory/pharmacy workflows, finance posting/reconciliation, platform user/RBAC management, email verification/password delivery, MFA verification, and private-file/MinIO integration.

Status: NOT IMPLEMENTED or BLOCKED pending approved domain services, records, workflows, and credentials. No fake records were inserted.
