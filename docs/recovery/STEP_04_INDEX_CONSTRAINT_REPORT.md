# MEDICORE Recovery Step 04 — Index and Constraint Report

Status: PASS for applied catalog objects; NOT VERIFIED for production query performance.

- Indexes: 2,361.
- Primary keys: 1,906.
- Unique constraints: 452.
- Check constraints: 150.
- Appointment/bed/inventory concurrency policies were not benchmarked with concurrent requests.
- No `EXPLAIN ANALYZE` was run against populated data because the authorized database contains no records.
- The repaired notification status index now references `sent_at`, an actual column.

