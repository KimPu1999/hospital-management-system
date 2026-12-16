-- Records the raw SQL foundation files applied to this database.
CREATE TABLE IF NOT EXISTS medicore_schema_migrations (
    migration_name varchar(180) PRIMARY KEY,
    checksum_sha256 char(64) NOT NULL,
    applied_at timestamptz NOT NULL DEFAULT now()
);
