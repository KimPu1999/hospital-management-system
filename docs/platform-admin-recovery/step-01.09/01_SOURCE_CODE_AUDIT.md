# Source code audit

The repository contains PostgreSQL-backed `users`, memberships, roles, permissions, role assignments, invitations, MFA settings, sessions and security events. Platform routes are guarded by Sanctum and the existing `platform_administrator` assignment. The `/users`, `/roles` and `/permissions` tenant routes were placeholder empty responses. This step replaces only the user placeholder with verified platform-scoped read/detail/profile endpoints.

The repository does not contain a complete invitation service, role editor, permission matrix service, effective-permission resolver or approval workflow.
