# Database schema
The initial SQL migration is `backend/database/migrations/0001_phase01_schema.sql`. It creates UUID-based tenant hierarchy, access-control, preferences, settings, feature flags, and audit tables with foreign keys, unique constraints, and tenant-aware indexes.

