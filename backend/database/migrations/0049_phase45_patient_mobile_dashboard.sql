-- Phase 45: native patient dashboard preferences.
-- Additive only. Clinical, billing and identity records remain canonical in
-- their existing tables and are never copied into this preference record.

CREATE TABLE IF NOT EXISTS patient_dashboard_preferences (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL UNIQUE REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    section_order jsonb NOT NULL DEFAULT '[]'::jsonb,
    quick_actions jsonb NOT NULL DEFAULT '[]'::jsonb,
    density varchar(20) NOT NULL DEFAULT 'comfortable',
    selected_context jsonb NOT NULL DEFAULT '{}'::jsonb,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT patient_dashboard_density_check CHECK (density IN ('comfortable', 'compact'))
);
