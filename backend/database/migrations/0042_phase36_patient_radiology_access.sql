-- Phase 36: patient radiology access boundary.
-- RIS/PACS, DICOM and radiology report tables remain canonical. These tables
-- only hold explicit patient image grants, short-lived viewer sessions and
-- opaque report verification references.

CREATE TABLE IF NOT EXISTS patient_imaging_access_grants (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    study_id uuid NOT NULL REFERENCES dicom_studies(id) ON DELETE RESTRICT,
    release_version varchar(80),
    allow_metadata boolean NOT NULL DEFAULT false,
    allow_images boolean NOT NULL DEFAULT false,
    allow_report_link boolean NOT NULL DEFAULT false,
    allow_report_download boolean NOT NULL DEFAULT false,
    allow_dicom_export boolean NOT NULL DEFAULT false,
    policy_reference varchar(160),
    issued_at timestamptz NOT NULL DEFAULT now(),
    expires_at timestamptz,
    revoked_at timestamptz,
    created_by uuid REFERENCES users(id) ON DELETE SET NULL,
    created_at timestamptz NOT NULL DEFAULT now()
);
CREATE UNIQUE INDEX IF NOT EXISTS patient_imaging_access_grants_current_idx
    ON patient_imaging_access_grants (tenant_id, portal_account_id, patient_id, study_id, COALESCE(release_version, ''))
    WHERE revoked_at IS NULL;
CREATE INDEX IF NOT EXISTS patient_imaging_access_grants_lookup_idx
    ON patient_imaging_access_grants (tenant_id, portal_account_id, patient_id, study_id, revoked_at, expires_at);

CREATE TABLE IF NOT EXISTS patient_imaging_viewer_sessions (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    grant_id uuid NOT NULL REFERENCES patient_imaging_access_grants(id) ON DELETE RESTRICT,
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    study_id uuid NOT NULL REFERENCES dicom_studies(id) ON DELETE RESTRICT,
    session_digest char(64) NOT NULL UNIQUE,
    status varchar(24) NOT NULL DEFAULT 'active',
    issued_at timestamptz NOT NULL DEFAULT now(),
    expires_at timestamptz NOT NULL,
    revoked_at timestamptz,
    last_seen_at timestamptz,
    CHECK (status IN ('active','expired','revoked')),
    CHECK (expires_at > issued_at)
);
CREATE INDEX IF NOT EXISTS patient_imaging_viewer_sessions_lookup_idx
    ON patient_imaging_viewer_sessions (tenant_id, portal_account_id, patient_id, study_id, status, expires_at);

CREATE TABLE IF NOT EXISTS patient_radiology_qr_tokens (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    report_id uuid NOT NULL REFERENCES radiology_reports(id) ON DELETE RESTRICT,
    report_version integer NOT NULL,
    token_digest char(64) NOT NULL UNIQUE,
    issued_at timestamptz NOT NULL DEFAULT now(),
    expires_at timestamptz NOT NULL,
    revoked_at timestamptz,
    CHECK (expires_at > issued_at)
);
CREATE INDEX IF NOT EXISTS patient_radiology_qr_lookup_idx
    ON patient_radiology_qr_tokens (tenant_id, patient_id, report_id, report_version, expires_at, revoked_at);
