# PostgreSQL performance

Date-filtered counts use indexed primary/source columns where available, but no EXPLAIN ANALYZE or representative workload benchmark was run. Daily trend queries are bounded by a 366-day request limit; p95 targets remain unmeasured.
