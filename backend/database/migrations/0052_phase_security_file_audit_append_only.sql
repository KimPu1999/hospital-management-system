-- Phase 05.11: protect private-file access evidence from application mutation.
-- Apply through the repository SQL migration runner; this is additive and
-- does not rewrite or delete existing audit history.
DO $$
BEGIN
    IF to_regclass('public.file_access_audits') IS NOT NULL THEN
        DROP TRIGGER IF EXISTS file_access_audits_append_only ON file_access_audits;
        CREATE TRIGGER file_access_audits_append_only
            BEFORE UPDATE OR DELETE ON file_access_audits
            FOR EACH ROW EXECUTE FUNCTION prevent_audit_log_mutation();
    END IF;
END $$;
