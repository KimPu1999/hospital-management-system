# Form Inventory

The login form validates required email/password fields client-side and submits through the CSRF-aware API client. Tenant, organization and hospital forms expose required identifiers and names/codes; backend validation remains authoritative. Duplicate submission is guarded by a saving/loading state. Dropdown-backed relationship selection, unsaved-change protection and server-paginated form feedback are NOT IMPLEMENTED.
