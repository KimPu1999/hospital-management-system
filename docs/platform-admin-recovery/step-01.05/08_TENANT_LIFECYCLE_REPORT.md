# Tenant lifecycle

Tenant list/update exists, but arbitrary lifecycle mutation is not considered a complete state machine. Explicit archive/restore uses an approved status/is_active field when configured; verification, approval, suspension policy and transition prerequisites remain incomplete.

