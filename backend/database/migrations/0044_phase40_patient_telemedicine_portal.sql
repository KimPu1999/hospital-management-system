-- Phase 40: patient telemedicine boundary.
-- The Phase 17 transport/video tables remain canonical. These tables add only
-- the missing patient-scoped consent and guarded session lifecycle records.
CREATE TABLE IF NOT EXISTS telemedicine_consent_records (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    appointment_id uuid NOT NULL REFERENCES appointments(id) ON DELETE RESTRICT,
    appointment_link_id uuid NOT NULL REFERENCES telemedicine_appointment_links(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    portal_account_id uuid NOT NULL REFERENCES patient_portal_accounts(id) ON DELETE RESTRICT,
    patient_consent_id uuid REFERENCES patient_consents(id) ON DELETE SET NULL,
    consent_code varchar(80) NOT NULL DEFAULT 'telemedicine_consultation',
    template_version varchar(80) NOT NULL,
    locale varchar(10) NOT NULL DEFAULT 'en',
    decision varchar(20) NOT NULL,
    accepted_at timestamptz,
    withdrawn_at timestamptz,
    captured_by uuid REFERENCES users(id) ON DELETE SET NULL,
    evidence_hash varchar(128),
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT telemedicine_consent_decision_check CHECK (decision IN ('accepted','declined','withdrawn')),
    CONSTRAINT telemedicine_consent_locale_check CHECK (locale IN ('en','my'))
);

CREATE INDEX IF NOT EXISTS telemedicine_consent_lookup_idx
    ON telemedicine_consent_records (tenant_id, appointment_id, patient_id, decision, accepted_at DESC);

CREATE TABLE IF NOT EXISTS telemedicine_sessions (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    appointment_id uuid NOT NULL REFERENCES appointments(id) ON DELETE RESTRICT,
    appointment_link_id uuid NOT NULL REFERENCES telemedicine_appointment_links(id) ON DELETE RESTRICT,
    patient_id uuid NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    responsible_practitioner_id uuid REFERENCES practitioners(id) ON DELETE SET NULL,
    encounter_id uuid REFERENCES encounters(id) ON DELETE SET NULL,
    status varchar(30) NOT NULL DEFAULT 'scheduled',
    media_status varchar(30) NOT NULL DEFAULT 'not_connected',
    admitted_at timestamptz,
    started_at timestamptz,
    ended_at timestamptz,
    ended_reason varchar(80),
    created_by uuid REFERENCES users(id) ON DELETE SET NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT telemedicine_session_status_check CHECK (status IN ('scheduled','checked_in','waiting','admitted','in_progress','clinically_completed','cancelled','no_show','disconnected')),
    CONSTRAINT telemedicine_session_media_status_check CHECK (media_status IN ('not_connected','connecting','connected','degraded','reconnecting','failed','disconnected'))
);

CREATE UNIQUE INDEX IF NOT EXISTS telemedicine_active_session_idx
    ON telemedicine_sessions (tenant_id, appointment_id)
    WHERE status IN ('checked_in','waiting','admitted','in_progress','disconnected');

CREATE INDEX IF NOT EXISTS telemedicine_session_patient_idx
    ON telemedicine_sessions (tenant_id, patient_id, updated_at DESC);

CREATE TABLE IF NOT EXISTS telemedicine_session_participants (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id uuid NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    session_id uuid NOT NULL REFERENCES telemedicine_sessions(id) ON DELETE RESTRICT,
    portal_account_id uuid REFERENCES patient_portal_accounts(id) ON DELETE SET NULL,
    user_id uuid REFERENCES users(id) ON DELETE SET NULL,
    practitioner_id uuid REFERENCES practitioners(id) ON DELETE SET NULL,
    participant_role varchar(30) NOT NULL,
    authorization_status varchar(24) NOT NULL DEFAULT 'authorized',
    joined_at timestamptz,
    left_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT telemedicine_participant_role_check CHECK (participant_role IN ('patient','guardian','doctor','staff','interpreter','caregiver')),
    CONSTRAINT telemedicine_participant_authorization_check CHECK (authorization_status IN ('authorized','revoked','expired')),
    CONSTRAINT telemedicine_participant_subject_check CHECK (num_nonnulls(portal_account_id, user_id, practitioner_id) = 1)
);

CREATE UNIQUE INDEX IF NOT EXISTS telemedicine_session_participant_active_idx
    ON telemedicine_session_participants (session_id, COALESCE(portal_account_id, user_id, practitioner_id))
    WHERE left_at IS NULL AND authorization_status = 'authorized';

CREATE INDEX IF NOT EXISTS telemedicine_participant_account_idx
    ON telemedicine_session_participants (tenant_id, portal_account_id, session_id);
