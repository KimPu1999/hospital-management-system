# Phase 14 nursing architecture

Phase 14 adds tenant-scoped boundaries for nursing departments and stations, staff competency review, shifts and assignments, nursing assessments, individualized care plans, tasks, observations, rounds, handoff, escalation, wound/device care, and discharge preparation. Existing patient, encounter, practitioner, medication, pharmacy, bed, observation, and audit entities remain canonical sources.

The API currently returns empty data and refuses clinical writes until the configured service, authorization, institutional templates, and signing workflow are available. No nursing acuity, staffing safety score, diagnosis, or care recommendation is inferred.
