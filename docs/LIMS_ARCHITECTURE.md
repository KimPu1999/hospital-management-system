# LIMS architecture

Phase 10 adds a laboratory boundary over the Phase 07 clinical-order foundation. Orders, accessions, specimens, test executions, observations, diagnostic reports, quality records, reagent lots, and billing events are separate entities with traceable relationships. PostgreSQL is authoritative; queues, caches, and real-time events cannot authorize a clinical result release.

No test definitions, LOINC codes, reference intervals, critical thresholds, analyzer messages, patient results, or reagent stock are seeded. Clinical rules and terminology require legitimate source versions, laboratory governance, and qualified review.
