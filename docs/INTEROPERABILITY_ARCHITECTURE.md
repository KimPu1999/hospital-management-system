# Phase 27 — Interoperability Architecture

External connectivity is layered through partner registry, authenticated connection, protocol adapter, validation, terminology, identity/consent evaluation, canonical mapping, delivery tracking, provenance and audit. MEDICORE operational systems remain authoritative; external FHIR, HL7 v2, DICOM, insurance and payment messages cannot bypass domain policies.

FHIR capability metadata is intentionally minimal until approved R4/R5 resource adapters exist. Unsupported interactions must return a standards-compliant OperationOutcome from the production adapter.
