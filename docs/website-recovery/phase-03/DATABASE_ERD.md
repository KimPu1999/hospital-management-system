# Phase 03 Database ERD

Verified relationship spine:

```text
tenants
  ├── organizations ── hospitals ── branches ── departments
  ├── users ── user_tenant_memberships ── roles
  ├── patients ── patient_portal_links ── users
  ├── appointments ── encounters ── clinical/lab/imaging/pharmacy records
  └── wards/rooms ── inpatient_beds ── bed_allocations
```

The diagram reflects verified table/column names and UUID ownership, not every domain table. A complete graph render and domain review remain NOT VERIFIED.
