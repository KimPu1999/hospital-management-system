-- Phase 41: patient-owned health tracking. These records are not clinical
-- observations and must never be silently promoted to verified clinical data.
CREATE TABLE IF NOT EXISTS patient_health_measurement_catalog (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid REFERENCES tenants(id) ON DELETE CASCADE,
    code varchar(60) NOT NULL,
    display_name varchar(160) NOT NULL,
    allowed_units jsonb NOT NULL DEFAULT '[]'::jsonb,
    status varchar(20) NOT NULL DEFAULT 'active',
    UNIQUE(tenant_id, code)
);

CREATE TABLE IF NOT EXISTS patient_health_measurements (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    measurement_type varchar(60) NOT NULL,
    value_payload jsonb NOT NULL,
    original_unit varchar(40),
    normalized_value numeric,
    normalized_unit varchar(40),
    measured_at timestamptz NOT NULL,
    source varchar(30) NOT NULL DEFAULT 'patient_reported',
    context varchar(80),
    method varchar(100),
    device_reference varchar(180),
    note text,
    review_status varchar(30) NOT NULL DEFAULT 'recorded',
    correction_of uuid REFERENCES patient_health_measurements(id) ON DELETE SET NULL,
    idempotency_key varchar(160) NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT patient_health_measurement_source_check CHECK (source IN ('patient_reported','caregiver_reported','device_imported','derived')),
    CONSTRAINT patient_health_measurement_review_check CHECK (review_status IN ('recorded','imported','pending_review','reviewed','corrected','entered_in_error')),
    UNIQUE(tenant_id, portal_account_id, idempotency_key)
);

CREATE INDEX IF NOT EXISTS patient_health_measurements_lookup_idx
    ON patient_health_measurements (tenant_id, patient_id, measurement_type, measured_at DESC);

CREATE TABLE IF NOT EXISTS patient_health_measurement_corrections (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    measurement_id uuid NOT NULL REFERENCES patient_health_measurements(id) ON DELETE RESTRICT,
    previous_payload jsonb NOT NULL,
    corrected_payload jsonb NOT NULL,
    reason text NOT NULL,
    corrected_by uuid NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    corrected_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS patient_health_journal_entries (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    title varchar(240),
    body text NOT NULL,
    entry_at timestamptz NOT NULL DEFAULT now(),
    is_private boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS patient_health_journal_lookup_idx
    ON patient_health_journal_entries (tenant_id, patient_id, entry_at DESC);

CREATE TABLE IF NOT EXISTS patient_health_symptoms (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    symptom_text varchar(240) NOT NULL,
    severity varchar(30),
    started_at timestamptz,
    ended_at timestamptz,
    note text,
    created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS patient_health_goals (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    goal_reference varchar(120),
    description text NOT NULL,
    status varchar(24) NOT NULL DEFAULT 'draft',
    approved_by uuid REFERENCES practitioners(id) ON DELETE SET NULL,
    approved_at timestamptz,
    target_at date,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS patient_health_sharing_grants (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    practitioner_id uuid NOT NULL REFERENCES practitioners(id) ON DELETE RESTRICT,
    scope jsonb NOT NULL DEFAULT '{}'::jsonb,
    status varchar(24) NOT NULL DEFAULT 'active',
    starts_at timestamptz NOT NULL DEFAULT now(),
    expires_at timestamptz,
    revoked_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS patient_health_sharing_lookup_idx
    ON patient_health_sharing_grants (tenant_id, patient_id, status, expires_at);

CREATE TABLE IF NOT EXISTS patient_health_device_connections (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    provider varchar(80) NOT NULL,
    device_reference varchar(180),
    status varchar(24) NOT NULL DEFAULT 'not_configured',
    permission_state varchar(24) NOT NULL DEFAULT 'unknown',
    last_synced_at timestamptz,
    revoked_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now()
);
