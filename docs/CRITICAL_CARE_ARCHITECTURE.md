# Critical care architecture

Phase 13 adds tenant-scoped storage and API boundaries for Emergency, ICU, and NICU workflows. The boundaries intentionally return empty datasets until an authorized service is configured. No patient, triage, score, alert, device, or newborn data is seeded.

Clinical protocols, thresholds, scoring rules, device integrations, alert routing, identity reconciliation, and medication workflows require institutional validation and qualified-user authorization.
