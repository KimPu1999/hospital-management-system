# FHIR API Reference

The management boundary is exposed under `/api/v1/fhir/*`; standards-facing metadata is available at `/api/v1/fhir/r4/metadata` and `/api/v1/fhir/r5/metadata`. The current declaration advertises metadata and JSON format only; no resource interaction is advertised while adapters are unconfigured.

Production work must add resource-specific authorization, search bounds, consent/SMART scopes, provenance, validation, OperationOutcome handling and approved write workflows.
