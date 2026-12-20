# Verification matrix

| Module | Create/read/update | Search/filter/sort/page | Relationship check | Runtime evidence | Status |
|---|---|---|---|---|---|
| Organizations | source PASS | source PASS | tenant existence | not verified | PARTIAL |
| Tenants | source PASS | source PASS | slug DB uniqueness | not verified | PARTIAL |
| Hospitals | source PASS | source PASS | tenant/org scope | not verified | PARTIAL |
| Branches | source PASS | source PASS | tenant/hospital scope | not verified | PARTIAL |
| Departments | source PASS | source PASS | tenant/hospital/branch/parent | not verified | PARTIAL |
| Hospital groups | not implemented | not applicable | not applicable | none | NOT IMPLEMENTED |
| Provisioning/invitations | not implemented | not applicable | not applicable | none | NOT IMPLEMENTED |
| Browser/security/concurrency | none | none | none | unavailable | BLOCKED/NOT VERIFIED |

