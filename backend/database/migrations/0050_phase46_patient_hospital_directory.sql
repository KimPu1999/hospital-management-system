-- Phase 46: patient-facing hospital directory publication and preferences.
-- Directory rows are projections of canonical hospital records; this migration
-- never creates hospitals, branches, departments, or services.
CREATE TABLE IF NOT EXISTS directory_publications (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    entity_type varchar(40) NOT NULL,
    entity_id uuid NOT NULL,
    status varchar(24) NOT NULL DEFAULT 'draft',
    payload jsonb NOT NULL DEFAULT '{}'::jsonb,
    verified_at timestamptz,
    published_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE (tenant_id, entity_type, entity_id),
    CONSTRAINT directory_publication_status_check CHECK (status IN ('draft','pending_review','published','unpublished','rejected'))
);
CREATE INDEX IF NOT EXISTS directory_publications_lookup_idx ON directory_publications(entity_type, status, updated_at DESC);
CREATE INDEX IF NOT EXISTS directory_publications_entity_idx ON directory_publications(tenant_id, entity_type, entity_id);

CREATE TABLE IF NOT EXISTS patient_hospital_favorites (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE CASCADE,
    hospital_id uuid NOT NULL REFERENCES hospitals(id) ON DELETE CASCADE,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE (portal_account_id, hospital_id)
);
CREATE INDEX IF NOT EXISTS patient_hospital_favorites_account_idx ON patient_hospital_favorites(portal_account_id, updated_at DESC);

CREATE TABLE IF NOT EXISTS patient_hospital_recent_views (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE CASCADE,
    hospital_id uuid NOT NULL REFERENCES hospitals(id) ON DELETE CASCADE,
    viewed_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE (portal_account_id, hospital_id)
);
CREATE INDEX IF NOT EXISTS patient_hospital_recent_views_account_idx ON patient_hospital_recent_views(portal_account_id, viewed_at DESC);
