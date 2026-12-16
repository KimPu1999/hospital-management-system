# Integration Audit

The intended path is frontend API client → `/api/v1` → authenticated backend route → service/model → PostgreSQL. Current execution stops at the backend runtime boundary: Composer dependencies, Laravel bootstrap and PostgreSQL are unavailable.

The startup scripts now synchronize `NEXT_PUBLIC_API_URL` with `MEDICORE_API_PORT`, detect stale/mismatched service state, and distinguish an HTTP server from an application-ready server. `Failed to fetch` remains a genuine unavailable-service state until the blocked dependencies are installed and configured.
