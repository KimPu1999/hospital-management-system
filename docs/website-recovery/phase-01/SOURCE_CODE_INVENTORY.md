# Phase 01 Source Code Inventory

Read-only inventory counts excluding dependency trees/build caches:

| Category | Evidence | Status |
|---|---:|---|
| PHP source | 123 files | Active/foundation and boundary implementations |
| TypeScript/TSX | 271 files | Active pages, clients, components and tests |
| Eloquent models | 11 | Active but incomplete domain coverage |
| Controllers | 33 | Active API foundations/boundaries |
| SQL migration files | 32 | SQL foundation; no Laravel migration ledger |
| Test files discovered | 7 | Incomplete coverage |

Generated files include `.next/**` and `**/tsconfig.tsbuildinfo`; dependency trees are excluded. No files were deleted as unused. A verified-unused classification requires reference analysis per file and was not claimed.
