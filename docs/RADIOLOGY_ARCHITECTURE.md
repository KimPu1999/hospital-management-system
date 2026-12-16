# Radiology architecture

Phase 11 adds separate boundaries for imaging orders, accessions, appointments, safety screening, performed procedures, DICOM studies/series/instances, reports, critical findings, equipment, QC, and billing. PostgreSQL stores workflow metadata; PACS stores image objects. Viewer access must pass a protected application gateway and never rely on frontend filtering or DICOM PatientID alone.

No procedure codes, safety thresholds, DICOM objects, dose values, reports, or PACS credentials are seeded.
