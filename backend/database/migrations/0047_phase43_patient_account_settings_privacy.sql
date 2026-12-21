-- Phase 43: patient account settings, security visibility and privacy request
-- foundation. This migration is additive and must be applied through the
-- normal PostgreSQL migration procedure; it never deletes clinical records.

ALTER TABLE patient_portal_preferences ADD COLUMN IF NOT EXISTS date_format varchar(24) NOT NULL DEFAULT 'YYYY-MM-DD';
ALTER TABLE patient_portal_preferences ADD COLUMN IF NOT EXISTS time_format varchar(12) NOT NULL DEFAULT '24h';
ALTER TABLE patient_portal_preferences ADD COLUMN IF NOT EXISTS text_size varchar(16) NOT NULL DEFAULT 'default';
ALTER TABLE patient_portal_preferences ADD COLUMN IF NOT EXISTS reduced_motion boolean NOT NULL DEFAULT false;
ALTER TABLE patient_portal_preferences ADD COLUMN IF NOT EXISTS high_contrast boolean NOT NULL DEFAULT false;
ALTER TABLE patient_portal_preferences ADD COLUMN IF NOT EXISTS comfortable_spacing boolean NOT NULL DEFAULT false;

CREATE TABLE IF NOT EXISTS patient_account_pending_contact_changes (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    contact_type varchar(16) NOT NULL,
    destination_normalized varchar(255) NOT NULL,
    destination_mask varchar(255) NOT NULL,
    challenge_hash varchar(255) NOT NULL UNIQUE,
    expires_at timestamptz NOT NULL,
    attempts smallint NOT NULL DEFAULT 0,
    consumed_at timestamptz,
    superseded_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT pending_contact_type_check CHECK (contact_type IN ('email','phone'))
);
CREATE INDEX IF NOT EXISTS patient_pending_contact_lookup_idx
    ON patient_account_pending_contact_changes (portal_account_id, contact_type, expires_at)
    WHERE consumed_at IS NULL AND superseded_at IS NULL;

ALTER TABLE privacy_requests ADD COLUMN IF NOT EXISTS portal_account_id uuid REFERENCES patient_portal_accounts(id) ON DELETE SET NULL;
ALTER TABLE privacy_requests ADD COLUMN IF NOT EXISTS scope jsonb NOT NULL DEFAULT '{}'::jsonb;
ALTER TABLE privacy_requests ADD COLUMN IF NOT EXISTS reason text;
ALTER TABLE privacy_requests ADD COLUMN IF NOT EXISTS requested_at timestamptz NOT NULL DEFAULT now();
ALTER TABLE privacy_requests ADD COLUMN IF NOT EXISTS reviewed_at timestamptz;
ALTER TABLE privacy_requests ADD COLUMN IF NOT EXISTS outcome text;
ALTER TABLE privacy_requests ADD COLUMN IF NOT EXISTS updated_at timestamptz NOT NULL DEFAULT now();
CREATE INDEX IF NOT EXISTS privacy_requests_portal_account_idx
    ON privacy_requests (portal_account_id, requested_at DESC);
