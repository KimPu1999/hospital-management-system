# Phase 12 file upload

Implemented authenticated `POST /api/v1/files` with tenant context, hospital/branch scope checks, multipart validation, allowed MIME checks, configurable size limit, generated opaque keys, quarantine storage, SHA-256 metadata, and queued scan status. Runtime upload verification is **BLOCKED**.
