-- Phase 37: patient-facing IPD/admission boundary.
-- Clinical admission, bed, care, discharge and billing facts remain in the
-- canonical Phase 12+ services. These tables contain only portal requests.
CREATE TABLE IF NOT EXISTS patient_inpatient_service_requests (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    inpatient_encounter_id uuid NOT NULL REFERENCES inpatient_encounters(id) ON DELETE RESTRICT,
    category varchar(60) NOT NULL,
    message text NOT NULL,
    idempotency_key varchar(160) NOT NULL,
    status varchar(32) NOT NULL DEFAULT 'submitted',
    review_note text,
    submitted_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    cancelled_at timestamptz,
    UNIQUE (tenant_id, portal_account_id, inpatient_encounter_id, idempotency_key),
    CHECK (category IN ('housekeeping','comfort','information','non_urgent_support','other')),
    CHECK (status IN ('submitted','received','assigned','in_progress','completed','rejected','cancelled'))
);

CREATE TABLE IF NOT EXISTS patient_inpatient_meal_requests (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    inpatient_encounter_id uuid NOT NULL REFERENCES inpatient_encounters(id) ON DELETE RESTRICT,
    meal_period varchar(32) NOT NULL,
    message text,
    idempotency_key varchar(160) NOT NULL,
    status varchar(32) NOT NULL DEFAULT 'submitted',
    review_note text,
    submitted_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    cancelled_at timestamptz,
    UNIQUE (tenant_id, portal_account_id, inpatient_encounter_id, idempotency_key),
    CHECK (meal_period IN ('breakfast','lunch','dinner','snack','other')),
    CHECK (status IN ('submitted','under_review','approved','rejected','fulfilled','cancelled'))
);

CREATE INDEX IF NOT EXISTS patient_ipd_service_requests_lookup_idx
    ON patient_inpatient_service_requests (tenant_id, patient_id, inpatient_encounter_id, submitted_at DESC);
CREATE INDEX IF NOT EXISTS patient_ipd_meal_requests_lookup_idx
    ON patient_inpatient_meal_requests (tenant_id, patient_id, inpatient_encounter_id, submitted_at DESC);
