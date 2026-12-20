# Complete Page Inventory

| Route | Component | Current status |
|---|---|---|
| `/` | `app/page.tsx` | PASS — landing link to dashboard |
| `/login` | `app/login/page.tsx` | PASS — credential login and CSRF-aware API client |
| `/dashboard` | `app/dashboard/page.tsx` | NOT VERIFIED — real aggregate API, no chart/drill-down UI |
| `/tenants` | `PlatformDataPage` | NOT VERIFIED — read/search UI; create/update UI pending |
| `/hospitals` | `PlatformDataPage` | NOT VERIFIED — read/search UI; create/update UI pending |
| `/organizations` | `PlatformDataPage` | NOT VERIFIED — read/search UI; create/update UI pending |
| `/tenant-applications` | `PlatformDataPage` | NOT VERIFIED — read/search UI; workflow actions pending |

No other Platform Admin App Router pages were found in the source tree during this audit.
