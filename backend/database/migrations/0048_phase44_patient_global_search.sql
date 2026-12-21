-- Phase 44: patient global search preferences/history and bounded lookup indexes.
-- Search remains query-level authorized against canonical records; no global
-- clinical search projection is created by this migration.

CREATE TABLE IF NOT EXISTS patient_search_preferences (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL UNIQUE REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    history_enabled boolean NOT NULL DEFAULT false,
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS patient_search_history (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    query_ciphertext text NOT NULL,
    category varchar(32) NOT NULL DEFAULT 'all',
    context_fingerprint varchar(128) NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS patient_search_history_account_time_idx
    ON patient_search_history (portal_account_id, created_at DESC);

CREATE INDEX IF NOT EXISTS appointments_reference_lookup_idx
    ON appointments (tenant_id, lower(appointment_reference));
CREATE INDEX IF NOT EXISTS prescriptions_reference_lookup_idx
    ON prescriptions (tenant_id, lower(prescription_number));
CREATE INDEX IF NOT EXISTS laboratory_report_reference_lookup_idx
    ON laboratory_diagnostic_reports (tenant_id, lower(report_number));
CREATE INDEX IF NOT EXISTS radiology_report_reference_lookup_idx
    ON radiology_reports (tenant_id, lower(report_number));
CREATE INDEX IF NOT EXISTS patient_invoice_reference_lookup_idx
    ON patient_invoices (tenant_id, lower(invoice_number));
CREATE INDEX IF NOT EXISTS payment_reference_lookup_idx
    ON payment_transactions (tenant_id, lower(payment_reference));
CREATE INDEX IF NOT EXISTS patient_support_reference_lookup_idx
    ON patient_support_ticket_details (tenant_id, lower(patient_visible_reference));
