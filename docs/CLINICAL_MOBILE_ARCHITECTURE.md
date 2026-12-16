# Phase 24 — Doctor and Nurse Mobile Architecture

Phase 24 adds a shared staff-mobile boundary for MEDICORE Doctor and MEDICORE Nurse. Mobile clients must reuse Laravel authentication, clinical privileges, patient assignment, encounter context and canonical clinical services. They must not maintain a second clinical database.

The migration stores device/session/security/preferences, encrypted-draft metadata, idempotent sync operations, conflicts, scan events, push-token references and access audit events. Clinical notes, prescriptions, orders, observations, medication administrations and handovers remain in existing domain tables.
