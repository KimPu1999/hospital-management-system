-- Phase 35: patient medication and laboratory portal read models.
-- Canonical prescriptions, dispensing and LIMS records remain authoritative.
-- These tables contain only patient-originated preferences, reports and
-- opaque references; they never replace prescribing, eMAR or LIMS workflows.

CREATE TABLE IF NOT EXISTS patient_medication_reminder_preferences (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    enabled boolean NOT NULL DEFAULT false,
    channels jsonb NOT NULL DEFAULT '[]'::jsonb,
    quiet_hours jsonb NOT NULL DEFAULT '{}'::jsonb,
    timezone varchar(80),
    version integer NOT NULL DEFAULT 1,
    updated_at timestamptz NOT NULL DEFAULT now(),
    created_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE (tenant_id, portal_account_id, patient_id)
);

CREATE TABLE IF NOT EXISTS patient_medication_logs (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    prescription_item_id uuid REFERENCES prescription_items(id) ON DELETE RESTRICT,
    prescription_version integer,
    occurrence_reference varchar(160),
    reported_status varchar(24) NOT NULL,
    reported_at timestamptz NOT NULL,
    note text,
    idempotency_key varchar(160) NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    CHECK (reported_status IN ('taken','not_taken','unsure')),
    UNIQUE (tenant_id, portal_account_id, idempotency_key)
);
CREATE INDEX IF NOT EXISTS patient_medication_logs_lookup_idx
    ON patient_medication_logs (tenant_id, portal_account_id, patient_id, reported_at DESC);

CREATE TABLE IF NOT EXISTS patient_medication_log_corrections (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    log_id uuid NOT NULL REFERENCES patient_medication_logs(id) ON DELETE RESTRICT,
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    corrected_status varchar(24),
    corrected_reported_at timestamptz,
    reason text NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    CHECK (corrected_status IS NULL OR corrected_status IN ('taken','not_taken','unsure'))
);

CREATE TABLE IF NOT EXISTS patient_medication_refill_requests (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    prescription_id uuid NOT NULL REFERENCES prescriptions(id) ON DELETE RESTRICT,
    prescription_version integer NOT NULL,
    idempotency_key varchar(160) NOT NULL,
    status varchar(32) NOT NULL DEFAULT 'submitted',
    reason text,
    reviewed_by uuid REFERENCES users(id) ON DELETE SET NULL,
    reviewed_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CHECK (status IN ('submitted','under_review','additional_info','approved','rejected','cancelled','completed')),
    UNIQUE (tenant_id, portal_account_id, idempotency_key)
);
CREATE UNIQUE INDEX IF NOT EXISTS patient_medication_refill_pending_idx
    ON patient_medication_refill_requests (tenant_id, portal_account_id, prescription_id)
    WHERE status IN ('submitted','under_review','additional_info','approved');

CREATE TABLE IF NOT EXISTS patient_secure_qr_tokens (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    purpose varchar(40) NOT NULL,
    resource_id uuid NOT NULL,
    resource_version varchar(80),
    token_digest char(64) NOT NULL UNIQUE,
    issued_at timestamptz NOT NULL DEFAULT now(),
    expires_at timestamptz NOT NULL,
    revoked_at timestamptz,
    CHECK (purpose IN ('prescription','laboratory_report')),
    CHECK (expires_at > issued_at)
);
CREATE INDEX IF NOT EXISTS patient_secure_qr_lookup_idx
    ON patient_secure_qr_tokens (tenant_id, patient_id, purpose, resource_id, expires_at, revoked_at);
