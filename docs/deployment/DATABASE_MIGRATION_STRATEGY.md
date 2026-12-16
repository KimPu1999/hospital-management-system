# Database Migration Strategy

Run migrations in an isolated staging clone first. Use additive, backward-compatible changes, lock/time limits, backups and explicit rollback/forward-fix plans. Validate tenant isolation and clinical/financial reconciliation before production rollout.
