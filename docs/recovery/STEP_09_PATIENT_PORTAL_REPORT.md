# Phase 09 patient portal

Two route pages were inventoried. Patient login now makes a real `/patient/auth/login` request; the current backend intentionally returns `503 PATIENT_AUTH_SERVICE_NOT_CONFIGURED`, so no token is stored on failure. Patient clinical data is not fabricated. Status: **BLOCKED/PARTIAL**.
