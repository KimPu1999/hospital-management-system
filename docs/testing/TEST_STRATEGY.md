# Test Strategy

Use synthetic tenants and patients only. Run PHP lint, backend unit/feature tests, PostgreSQL migration tests, Redis/queue tests, TypeScript/build, browser tests, Flutter analyze/test when SDKs exist, FastAPI tests, FHIR/HL7 validation, security regression, concurrency, performance smoke and backup/restore verification. Never reset or test against a production database.
