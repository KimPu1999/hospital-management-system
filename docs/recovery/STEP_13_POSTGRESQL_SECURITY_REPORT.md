# Phase 13 PostgreSQL security

Schema audit found tenant foreign keys and membership tables. Added an unapplied Phase 13 migration with membership indexes and append-only audit/security-event triggers. RLS was not enabled blindly; runtime role/policy/pooling tests are **NOT VERIFIED**.
