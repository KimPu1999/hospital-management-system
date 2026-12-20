# Authorization Audit

Platform API checks for an authenticated user with the `platform_administrator` role. No literal `platform` UUID context is used. Platform routes are separated from tenant-context routes. Direct negative tests for a non-platform role, cross-tenant UUID, export and realtime channels are NOT VERIFIED. The Platform Admin UI does not yet expose granular permission management.
