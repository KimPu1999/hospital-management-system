# Phase 15 mobile API inventory

| Consumer | Endpoint | Auth/context | Status |
|---|---|---|---|
| All apps | `POST /api/v1/auth/login` | Public login; token returned | Source integrated; runtime blocked |
| All apps | `GET /api/v1/auth/me` | Bearer + tenant when configured | Source integrated; runtime blocked |
| All apps | `POST /api/v1/auth/logout` | Bearer + tenant when configured | Source integrated; runtime blocked |
| Patient | `GET /api/v1/patient-portal/dashboard` | Sanctum + tenant | Endpoint source exists; runtime blocked |
| Doctor | `GET /api/v1/doctor/dashboard` | Sanctum + tenant | Endpoint source exists; runtime blocked |
| Nurse | `GET /api/v1/nurse/dashboard` | Sanctum + tenant | Endpoint source exists; runtime blocked |
