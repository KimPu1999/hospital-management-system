# User directory

Implemented server-side pagination, search over name/username/email, status filtering, tenant and role predicates, MFA enrollment filtering and stable sorting. Query authorization occurs before the query is returned through the existing platform-admin guard. No unauthorized frontend-only filter is treated as security.
