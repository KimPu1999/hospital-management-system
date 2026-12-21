-- Phase 34: patient OPD queue requests, opaque appointment QR credentials and
-- explicit clinical record release history. Canonical appointments, queues,
-- encounters and EHR tables remain authoritative.

CREATE TABLE IF NOT EXISTS patient_checkin_requests (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    appointment_id uuid NOT NULL REFERENCES appointments(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    patient_link_id uuid REFERENCES patient_account_links(id) ON DELETE SET NULL,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    idempotency_key varchar(160) NOT NULL,
    request_hash char(64) NOT NULL,
    status varchar(24) NOT NULL DEFAULT 'pending',
    requested_at timestamptz NOT NULL DEFAULT now(),
    reviewed_at timestamptz,
    reviewed_by uuid REFERENCES users(id) ON DELETE SET NULL,
    decision_reason text,
    UNIQUE (tenant_id, portal_account_id, appointment_id, idempotency_key),
    CHECK (status IN ('pending','approved','rejected','cancelled'))
);
CREATE INDEX IF NOT EXISTS patient_checkin_requests_appointment_idx
    ON patient_checkin_requests (tenant_id, appointment_id, status, requested_at DESC);

CREATE TABLE IF NOT EXISTS patient_appointment_qr_tokens (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    appointment_id uuid NOT NULL REFERENCES appointments(id) ON DELETE RESTRICT,
    patient_link_id uuid REFERENCES patient_account_links(id) ON DELETE SET NULL,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    token_digest char(64) NOT NULL UNIQUE,
    issued_at timestamptz NOT NULL DEFAULT now(),
    expires_at timestamptz NOT NULL,
    revoked_at timestamptz,
    consumed_at timestamptz,
    last_verified_at timestamptz,
    verification_count integer NOT NULL DEFAULT 0,
    CHECK (expires_at > issued_at)
);
CREATE INDEX IF NOT EXISTS patient_appointment_qr_lookup_idx
    ON patient_appointment_qr_tokens (tenant_id, appointment_id, expires_at, revoked_at);

CREATE TABLE IF NOT EXISTS clinical_record_releases (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    resource_type varchar(100) NOT NULL,
    resource_id uuid NOT NULL,
    record_version varchar(80),
    release_status varchar(24) NOT NULL DEFAULT 'released',
    policy_reference varchar(160),
    approved_by uuid REFERENCES users(id) ON DELETE SET NULL,
    released_at timestamptz,
    withdrawn_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    CHECK (release_status IN ('scheduled','released','restricted','withdrawn'))
);
CREATE UNIQUE INDEX IF NOT EXISTS clinical_record_releases_current_idx
    ON clinical_record_releases (tenant_id, patient_id, resource_type, resource_id, COALESCE(record_version, ''))
    WHERE release_status IN ('scheduled','released','restricted');
CREATE INDEX IF NOT EXISTS clinical_record_releases_lookup_idx
    ON clinical_record_releases (tenant_id, patient_id, resource_type, release_status, released_at DESC);

CREATE TABLE IF NOT EXISTS clinical_record_release_history (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    release_id uuid NOT NULL REFERENCES clinical_record_releases(id) ON DELETE RESTRICT,
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    action varchar(40) NOT NULL,
    actor_id uuid REFERENCES users(id) ON DELETE SET NULL,
    reason text,
    created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS clinical_record_release_history_lookup_idx
    ON clinical_record_release_history (tenant_id, release_id, created_at DESC);
