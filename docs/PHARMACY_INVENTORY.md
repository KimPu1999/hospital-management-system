# Pharmacy inventory foundation

The Phase 09 migration uses batch-aware, tenant-scoped inventory boundaries: pharmacy locations, storage locations, batches, balances, reservations, append-only ledger entries, dispensing allocations, recalls, quarantine, disposal, thresholds, and price/charge references.

FEFO and final dispensing must run in a database transaction with row locking, revalidation of expiry/quality/recall state, idempotency, and compensating reversals. Patient returns default to quarantine and are never silently restocked. PostgreSQL remains authoritative; caches and real-time events cannot authorize stock movement.
