# eMAR and BCMA safety boundary

The schema separates medication orders, administration occurrences, administration events, exceptions, verification sessions, patient wristbands, medication barcode mappings, scan events, and independent verification. A successful scan never marks a medication administered. Administration must validate patient identity, current medication-order version, timing, route, quantity, authorization, and required independent verification on the server.

Barcode formats, high-alert rules, controlled-medication rules, exception reasons, and downtime reconciliation require qualified institutional validation. The Phase 14 placeholder API does not perform a clinical verification or create an administration.
