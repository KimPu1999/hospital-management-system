# Phase 25 — Communication Architecture

Phase 25 establishes a tenant-scoped communication boundary for notification events/outbox, templates, preferences, recipients, delivery attempts, device tokens, clinical alerts, secure conversations, support and CMS content. PostgreSQL is authoritative for idempotency and state; Redis/queues/Reverb are coordination and delivery infrastructure only.

Clinical alerts and restricted conversations require responsible-care authorization and minimum-necessary scope. Public content is a separate read-only representation and only approved/published content may be returned.
