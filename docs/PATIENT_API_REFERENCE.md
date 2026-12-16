# Patient API Reference

Patient endpoints are versioned under `/api/v1/patient`. Public discovery is under `/api/v1/public`. The Laravel boundary provides pagination metadata, request identifiers and safe errors while the source services are disconnected.

Implemented boundary groups include patient authentication, profile/identity, appointments, telemedicine, released health records, documents, billing/payment references, insurance, family/consent, messaging/support, notifications and medication reminders. The migration adds only portal account/link/device/consent-adjacent references and does not duplicate canonical clinical or financial tables.
