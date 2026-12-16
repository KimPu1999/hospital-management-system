# Phase 11 event payload contracts

Implemented event payload fields: `event_id`, `event_type`, `schema_version`, `resource_id`, `resource_version`, `tenant_id`, plus the relevant user or hospital identifier. Payloads intentionally exclude patient names, clinical content, credentials, and full Eloquent models.
