-- Phase 42: patient support boundary on top of the existing support domain.
CREATE TABLE IF NOT EXISTS patient_support_ticket_details (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    ticket_id uuid NOT NULL REFERENCES support_tickets(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    branch_id uuid REFERENCES branches(id) ON DELETE SET NULL,
    patient_visible_reference varchar(80) NOT NULL,
    related_resource_type varchar(100),
    related_resource_id uuid,
    idempotency_key varchar(160) NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE(tenant_id, patient_visible_reference),
    UNIQUE(tenant_id, portal_account_id, idempotency_key),
    UNIQUE(ticket_id)
);

CREATE TABLE IF NOT EXISTS patient_support_ticket_status_history (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    ticket_id uuid NOT NULL REFERENCES support_tickets(id) ON DELETE RESTRICT,
    previous_status varchar(30),
    new_status varchar(30) NOT NULL,
    changed_by_user_id uuid REFERENCES users(id) ON DELETE SET NULL,
    changed_by_patient_account_id uuid REFERENCES patient_portal_accounts(id) ON DELETE SET NULL,
    reason text,
    created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS patient_support_ticket_scope_idx
    ON patient_support_ticket_details (tenant_id, portal_account_id, created_at DESC);
