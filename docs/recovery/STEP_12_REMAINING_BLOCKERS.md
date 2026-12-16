# Phase 12 remaining blockers

1. Install an approved MinIO distribution and `mc` for macOS 12 Intel, or configure an approved S3-compatible service.
2. Install Composer dependencies including the S3 Flysystem adapter.
3. Apply and verify the additive file metadata schema through the approved database migration procedure.
4. Configure separate least-privilege MinIO application/backup/scanner credentials without committing secrets.
5. Configure an approved malware scanner before exposing any uploaded file.
6. Implement and test presigned URLs, version APIs, retention, quotas, analytics, backup/restore, and frontend upload/document flows.

Phase 13 must not begin until storage runtime and security verification are complete.
