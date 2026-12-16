# Phase 13 API authorization matrix

| API family | Authentication | Tenant context | Resource policy |
|---|---|---|---|
| Health/version/login | Public | Not applicable | Public boundary |
| Workspace/patients/appointments | Sanctum | Required | Partial tenant-scoped controllers |
| Files | Sanctum | Required | Tenant/resource checks; scan gate |
| Clinical/finance/HR families | Sanctum | Required by group | Generic/partial service boundaries |
| Broadcast auth | Sanctum | Channel membership | Channel-specific closures |
