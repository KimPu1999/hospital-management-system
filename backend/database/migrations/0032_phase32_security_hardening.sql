-- Phase 13 additive security hardening. Apply only through the approved
-- migration procedure after reviewing the live database and audit retention policy.
CREATE OR REPLACE FUNCTION prevent_audit_log_mutation() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Append-only audit records cannot be modified or deleted';
END;
$$;
DROP TRIGGER IF EXISTS audit_logs_append_only ON audit_logs;
CREATE TRIGGER audit_logs_append_only BEFORE UPDATE OR DELETE ON audit_logs FOR EACH ROW EXECUTE FUNCTION prevent_audit_log_mutation();
DROP TRIGGER IF EXISTS security_events_append_only ON security_events;
CREATE TRIGGER security_events_append_only BEFORE UPDATE OR DELETE ON security_events FOR EACH ROW EXECUTE FUNCTION prevent_audit_log_mutation();

CREATE INDEX IF NOT EXISTS user_tenant_memberships_tenant_user_idx ON user_tenant_memberships(tenant_id, user_id);
CREATE INDEX IF NOT EXISTS user_hospital_memberships_hospital_user_idx ON user_hospital_memberships(hospital_id, user_id);
CREATE INDEX IF NOT EXISTS user_branch_memberships_branch_user_idx ON user_branch_memberships(branch_id, user_id);
