# Phase 15 tenant isolation

Mobile API requests read selected tenant, hospital, and branch identifiers from secure storage and send them as context headers. Server-side authorization remains authoritative. Context selection UI and cross-tenant runtime tests are **NOT VERIFIED**.
