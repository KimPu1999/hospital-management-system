-- Phase 12 additive private file metadata foundation. Apply only through the
-- approved migration procedure after reviewing the live schema.
CREATE TABLE IF NOT EXISTS stored_files (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    hospital_id uuid REFERENCES hospitals(id) ON DELETE RESTRICT,
    branch_id uuid REFERENCES branches(id) ON DELETE RESTRICT,
    uploaded_by uuid REFERENCES users(id) ON DELETE SET NULL,
    disk varchar(80) NOT NULL,
    bucket varchar(255),
    object_key varchar(1000) NOT NULL UNIQUE,
    original_filename varchar(500) NOT NULL,
    display_filename varchar(500) NOT NULL,
    mime_type varchar(160) NOT NULL,
    extension varchar(32),
    size_bytes bigint NOT NULL CHECK(size_bytes >= 0),
    sha256 char(64) NOT NULL,
    object_version_id varchar(255),
    category varchar(80) NOT NULL,
    classification varchar(32) NOT NULL DEFAULT 'restricted',
    scan_status varchar(32) NOT NULL DEFAULT 'pending',
    storage_status varchar(32) NOT NULL DEFAULT 'quarantined',
    resource_type varchar(100),
    resource_id uuid,
    retention_until date,
    legal_hold boolean NOT NULL DEFAULT false,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CHECK(classification IN ('restricted','confidential','internal')),
    CHECK(scan_status IN ('pending','scanning','clean','infected','scan_failed','review_required')),
    CHECK(storage_status IN ('quarantined','available','archived','deleted'))
);
CREATE INDEX IF NOT EXISTS stored_files_tenant_resource_idx ON stored_files(tenant_id, resource_type, resource_id);
CREATE INDEX IF NOT EXISTS stored_files_scan_status_idx ON stored_files(tenant_id, scan_status, storage_status);

CREATE TABLE IF NOT EXISTS file_versions (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    file_id uuid NOT NULL REFERENCES stored_files(id) ON DELETE RESTRICT,
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    previous_version_id uuid REFERENCES file_versions(id) ON DELETE RESTRICT,
    object_key varchar(1000) NOT NULL UNIQUE,
    object_version_id varchar(255),
    sha256 char(64) NOT NULL,
    size_bytes bigint NOT NULL CHECK(size_bytes >= 0),
    uploaded_by uuid REFERENCES users(id) ON DELETE SET NULL,
    revision_reason varchar(500),
    approval_status varchar(32) NOT NULL DEFAULT 'pending',
    is_current boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS file_versions_file_current_idx ON file_versions(file_id, is_current);

CREATE TABLE IF NOT EXISTS file_access_audits (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    file_id uuid NOT NULL REFERENCES stored_files(id) ON DELETE RESTRICT,
    actor_id uuid REFERENCES users(id) ON DELETE SET NULL,
    action varchar(40) NOT NULL,
    authorization_outcome varchar(20) NOT NULL,
    correlation_id varchar(120),
    created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS file_access_audits_file_time_idx ON file_access_audits(file_id, created_at DESC);
