# Medication safety boundary

Phase 09 defines the storage and API boundary for medication safety assessments. Assessments require an approved, versioned knowledge source and qualified clinical authorization. Allergy, interaction, duplicate-therapy, route, dose, high-alert, and controlled-medication checks must report `unavailable` or `incomplete` when their source or required patient data is missing.

The current development controller intentionally returns `MEDICATION_SAFETY_UNAVAILABLE` and never presents an all-clear result. Safety rules are data and governance concerns; no clinical interaction, dosing, or treatment content is seeded by this repository.
