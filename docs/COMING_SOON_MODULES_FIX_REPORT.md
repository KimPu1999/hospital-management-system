# MEDICORE Coming Soon Modules Fix Report

Date: 2026-12-16

## Scope

The six main “Coming Soon” surfaces were converted to real API-backed workspace pages:

- My Workspace (`/dashboard`) — requests the authenticated staff context.
- Patients (`/patients`) — requests the tenant-scoped patient directory.
- Appointments (`/appointments`) — requests the scheduling service.
- OPD (`/opd`) — requests authorized encounters and keeps identity/clinical safety boundaries visible.
- Analytics (`/analytics`) — requests the derived analytics overview and does not invent KPIs.
- Notifications (`/notifications`) — requests authenticated workplace notifications and protects message content.

## Changes

- Added `frontend/components/LiveWorkspace.tsx`, a shared loading, live, empty, unavailable and filterable resource view.
- Replaced the static dashboard, patient, appointment and OPD placeholders with live workspace pages.
- Added a notifications route and made analytics use a live API response.
- Removed `soon` navigation links for these modules and fixed the command palette to navigate to real routes.
- Updated the global API client to handle non-JSON errors safely and report HTTP status instead of throwing while parsing an empty response.
- Preserved backend authorization and tenant scoping. The UI never treats an empty response as a successful clinical, financial or operational result.

## Verification

- `git diff --check` — passed.
- `cd frontend && npm run typecheck` — passed.
- `cd frontend && npm run build` — passed; 96 app routes generated.

## Runtime note

The repository’s backend intentionally returns an unavailable/empty state when authentication, database, or the relevant service is not configured. That is displayed as `Unavailable` or `No live records`; no fabricated patient, appointment, notification, OPD, analytics, user or organization data is shown. Before production use, connect PostgreSQL/Redis, configure authentication, and verify each endpoint with an authorized tenant and role.
