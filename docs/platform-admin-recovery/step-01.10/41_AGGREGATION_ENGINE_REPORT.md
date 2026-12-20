# Aggregation engine

The implementation uses bounded request-time PostgreSQL counts and daily creation queries. There is no incremental aggregate table, checkpoint, late-arriving event processor or backfill engine. This is a foundation, not a warehouse replacement.
