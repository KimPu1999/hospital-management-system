# Workspace Switcher Report

The shell displays explicit Platform context and authorized tenant contexts returned by `/auth/me`. It does not use the literal string `platform` as a UUID. Selecting a tenant only stores the authorized tenant context; full cache invalidation, permission recalculation and backend context audit are NOT IMPLEMENTED.
