# Source code audit

Platform Admin uses `PlatformDataPage` for tenant, organization, hospital, branch and department directories. Laravel `PlatformAdminController` owns platform CRUD. Step 01.05 added department routes, scoped relationship validation, server-side query controls, detail routing and explicit lifecycle endpoints.

