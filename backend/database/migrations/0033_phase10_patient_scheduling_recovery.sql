-- Phase 10 recovery: deterministic MRN allocation and tenant-aware queue lookup.
CREATE TABLE IF NOT EXISTS patient_mrn_sequences (
    tenant_id uuid PRIMARY KEY REFERENCES tenants(id) ON DELETE RESTRICT,
    next_value bigint NOT NULL DEFAULT 1 CHECK (next_value > 0),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS queue_definitions_tenant_date_idx ON queue_definitions(tenant_id, queue_date, status);
CREATE INDEX IF NOT EXISTS appointments_tenant_practitioner_time_idx ON appointments(tenant_id, practitioner_id, starts_at, ends_at);
CREATE INDEX IF NOT EXISTS appointments_tenant_patient_time_idx ON appointments(tenant_id, patient_id, starts_at DESC);
