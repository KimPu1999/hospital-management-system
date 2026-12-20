# API Inventory

Platform routes discovered: 19. They cover dashboard, tenants, organizations, hospitals, branches, security events and audit logs with GET; tenants/organizations/hospitals/branches also have POST, GET-by-ID and PATCH routes. All routes are inside Sanctum auth and the controller performs a `platform_administrator` role check. Full policy, request-class and tenant-isolation coverage is NOT VERIFIED.
