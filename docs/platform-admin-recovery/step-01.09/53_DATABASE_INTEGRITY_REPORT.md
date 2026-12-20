# Database integrity

Existing schema uses UUID users, foreign keys for role/membership/security relationships, unique user email and scoped membership keys. No applied migration was rewritten and no database reset was run. Runtime duplicate and invalid relationship audits were not performed.
