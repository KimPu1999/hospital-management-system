# Verification Matrix

| Module | Route | Feature | Evidence | Status |
|---|---|---|---|---|
| Authentication | `/login` | Render login page | HTTP 200 | PASS |
| Authentication | API | CSRF initialization | HTTP 204 | PASS |
| Authentication | API | Invalid credentials rejected | HTTP 401 `INVALID_CREDENTIALS` | PASS |
| Platform API | `/platform/dashboard` | Unauthenticated request rejected | HTTP 401 JSON | PASS |
| Dashboard | `/dashboard` | Authenticated aggregate display | build only; no valid account test | NOT VERIFIED |
| Tenants | `/tenants` | create/update/list | source + build; DB persistence untested | NOT VERIFIED |
| Organizations | `/organizations` | create/update/list | source + build; DB persistence untested | NOT VERIFIED |
| Hospitals | `/hospitals` | create/update/list | source + build; DB persistence untested | NOT VERIFIED |
| Browser | all routes | console/network/responsive | browser tool unavailable | BLOCKED |
| Runtime | services | Reverb/queue/scheduler | port/process checks | BLOCKED |
