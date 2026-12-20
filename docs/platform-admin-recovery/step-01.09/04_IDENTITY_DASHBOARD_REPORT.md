# Identity dashboard

Implemented `GET /api/v1/platform/identity/overview` and `/users` KPI cards. Metrics are sourced from PostgreSQL: total users, active users, status counts, platform administrators, active tenant memberships, multiple workspaces, MFA required/enrolled, pending invitations and recent security events. Each unavailable metric carries a source reason; zero is not converted into unavailable.
