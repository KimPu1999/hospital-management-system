# Phase 02 Remaining Blockers

1. The SQL foundation has no Laravel migration table; reconcile schema history safely in Phase 03 with backup and isolated validation.
2. Clinical, finance, inventory and enterprise service boundaries lack authoritative connected workflows/data.
3. Full tenant/RBAC/patient-isolation and policy tests need isolated synthetic fixtures.
4. Queue worker, Reverb delivery, private object storage, email/MFA and external integrations are not fully verified.
5. Backend PHPUnit coverage is only 1 test/1 assertion.
