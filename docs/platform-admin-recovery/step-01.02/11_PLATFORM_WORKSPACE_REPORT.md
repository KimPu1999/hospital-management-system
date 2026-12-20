# Platform Workspace Report

Platform APIs authorize independently using the `platform_administrator` role and do not pass a literal `platform` UUID. `/auth/me` returns available tenant contexts separately from platform role data. Context switching and stale-cache/realtime invalidation are NOT IMPLEMENTED in Platform Admin.
