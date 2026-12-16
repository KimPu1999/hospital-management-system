# DICOM and PACS foundation

Phase 11 stores tenant-scoped study, series, instance, ingestion, conflict, and reconciliation metadata while keeping image binaries in a PACS boundary. Exact duplicate objects and conflicting SOP Instance UIDs require idempotent handling and quarantine; they are never silently overwritten. QIDO-RS, WADO-RS, STOW-RS, Modality Worklist, MPPS, Orthanc, and OHIF compatibility remain unverified until tested with supported devices and datasets.
