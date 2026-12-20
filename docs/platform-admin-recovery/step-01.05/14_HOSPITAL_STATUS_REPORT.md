# Hospital status

Explicit lifecycle endpoint exists for archive/restore. It succeeds only when the table exposes `status` or `is_active`; otherwise it returns a controlled `LIFECYCLE_NOT_CONFIGURED` conflict. Clinical readiness is not inferred.

