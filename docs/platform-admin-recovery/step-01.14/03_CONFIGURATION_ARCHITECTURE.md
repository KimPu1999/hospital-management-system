# Configuration Architecture

Implemented read-only overview separation: deployment/bootstrap metadata is exposed only as non-secret fields; persisted tenant/hospital/branch and integration tables are schema-guarded; provider credentials, external calls, publication and rollback are excluded. This is not a complete runtime settings service.
