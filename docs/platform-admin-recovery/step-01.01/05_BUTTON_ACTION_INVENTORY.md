# Button and Action Inventory

| Action | Location | Endpoint/effect | Status |
|---|---|---|---|
| Sign in securely | `/login` | `POST /api/v1/auth/login` | NOT VERIFIED — invalid path tested |
| Sign out | shell header | `POST /api/v1/auth/logout` | NOT VERIFIED |
| Create record | tenant/org/hospital pages | `POST /api/v1/platform/{resource}` | NOT VERIFIED |
| Update record | tenant/org/hospital table | `PATCH /api/v1/platform/{resource}/{id}` | NOT VERIFIED |
| Refresh | data pages | `GET /api/v1/platform/{resource}` | NOT VERIFIED |
| Edit cancel | data pages | local state reset | NOT VERIFIED |
| Navigation links | shell | Next route navigation | NOT VERIFIED |

Export, archive, restore, approve, reject, pagination, filter, download, print and bulk actions are NOT IMPLEMENTED.
