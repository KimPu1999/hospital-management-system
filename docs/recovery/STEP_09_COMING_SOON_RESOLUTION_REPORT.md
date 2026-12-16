# Phase 09 coming-soon resolution

Explicit unavailable/coming-soon states were reviewed. They communicate backend/service boundaries and remain where authoritative services are not implemented. The fake hospital login redirect was removed; patient login now performs an actual request and displays the backend `PATIENT_AUTH_SERVICE_NOT_CONFIGURED` response. Status: **PARTIAL**.
