# Database integrity

Draft creation uses a UUID and database timestamps; duplicate active contacts are blocked transactionally at application logic level, while existing schema constraints remain authoritative. No migration reset or destructive operation was run.

