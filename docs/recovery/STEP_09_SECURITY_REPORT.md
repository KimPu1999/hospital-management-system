# Phase 09 security

API clients use configurable origins, credentials, request IDs, timeout handling and bearer-token attachment. Public token login is marked CSRF-exempt at the client because it uses the API token endpoint; other mutations still initialize CSRF. Credentials and keys were not changed. Server runtime security review is **BLOCKED** pending Composer boot.
