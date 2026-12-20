# Database integrity

Existing foreign keys and scoped unique constraints remain authoritative. New writes validate tenant-compatible relationships before insert/update. No destructive migration or database reset was executed. Existing-data anomaly scan is NOT VERIFIED.

