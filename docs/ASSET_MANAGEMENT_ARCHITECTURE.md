# Phase 22 — Asset and Maintenance Architecture

Phase 22 adds a tenant-scoped PostgreSQL foundation for asset identity, medical equipment, lifecycle, location, assignment, verification, maintenance, calibration, facilities, monitoring and fixed-asset links.

`assets` is the operational identity. `medical_equipment` carries biomedical safety context. `maintenance_work_orders` carries service evidence. `fixed_asset_records` and `asset_depreciation_schedules` are accounting boundaries; they do not create ledger postings. Inventory, clinical, HR and finance remain separate systems connected by references.

Active assignment/location uniqueness, identifier uniqueness, idempotency keys, UTC timestamps, exact numeric readings and status history support concurrency-safe workflows. Physical actions require backend authorization and evidence.
