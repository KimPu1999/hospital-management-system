# Identity architecture

Canonical identity is the existing `users` table. Workspace identity is separated through `user_tenant_memberships`, `user_hospital_memberships`, `user_branch_memberships`, `user_department_memberships` and scoped `user_role_assignments`. Authentication uses Laravel Sanctum/session infrastructure. The recovered user APIs use these sources and never expose passwords, reset tokens, MFA secrets or recovery codes.

Complete centralized effective authorization and clinical privilege services remain missing.
