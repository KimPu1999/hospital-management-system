-- Phase 47: database-enforced practitioner capacity protection.
-- The application transaction remains responsible for the user-facing error;
-- this exclusion constraint closes the concurrent booking gap.
CREATE EXTENSION IF NOT EXISTS btree_gist;

ALTER TABLE appointments
    ADD CONSTRAINT appointments_practitioner_time_no_overlap
    EXCLUDE USING gist (
        tenant_id WITH =,
        practitioner_id WITH =,
        tstzrange(starts_at, ends_at, '[)') WITH &&
    )
    WHERE (status NOT IN ('cancelled', 'expired', 'no_show'));
