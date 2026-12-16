# Phase 13 frontend security

All frontend API clients now attach only locally selected tenant/hospital/branch context headers and bearer tokens; server authorization remains authoritative. Browser storage/session, context-switch UI, and stale-state tests are **NOT VERIFIED**.
