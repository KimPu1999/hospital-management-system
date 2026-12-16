# Backup Architecture

Phase 28 stores backup policy/run/verification and restore evidence metadata only. Backup encryption keys, credentials and plaintext artifacts must remain in approved secret/key/object-storage systems, not PostgreSQL metadata.
