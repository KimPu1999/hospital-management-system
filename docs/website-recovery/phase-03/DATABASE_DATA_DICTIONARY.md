# Phase 03 Database Data Dictionary

Verified key-table dictionary:

| Table | Key fields | Ownership/notes |
|---|---|---|
| `tenants` | uuid `id`, `slug`, `is_active`, `status` | platform tenant root |
| `hospitals` | uuid `id`, `tenant_id`, `organization_id`, `code` | tenant-scoped |
| `branches` | uuid `id`, `tenant_id`, `hospital_id`, `code` | tenant/hospital-scoped |
| `departments` | uuid `id`, `tenant_id`, `hospital_id`, `branch_id` | organizational scope |
| `users` | uuid `id`, unique email, status, password | password hidden by model |
| `patients` | uuid `id`, `tenant_id`, canonical MRN | patient identity root |
| `patient_portal_links` | uuid `id`, tenant/patient/user IDs, status | verified linkage required |
| `appointments` | uuid IDs, tenant/patient/practitioner/hospital/branch, timestamptz | booking scope |
| `encounters` | uuid IDs, tenant/patient/hospital/branch, status | clinical attribution |
| `inpatient_beds` | uuid `id`, tenant/ward/room, operational status | bed inventory |
| `user_tenant_memberships` | user/tenant/role UUIDs | authorization scope |

Full 1,845-table dictionary requires generated catalog export and domain-owner review; it is NOT VERIFIED here.
