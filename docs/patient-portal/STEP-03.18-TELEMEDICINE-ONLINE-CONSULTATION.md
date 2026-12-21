# MEDICORE Patient Portal — Step 03.18

## Telemedicine and online consultation boundary

Implemented a patient-scoped telemedicine foundation that reuses the existing
`patients`, `users`, `practitioners/doctors`, `hospitals`, `branches`,
`departments`, `appointments`, `encounters`, `prescriptions`, billing,
`conversations`, `messages`, `notifications`, guardian/verified-link and
consent domains. No duplicate patient, appointment, clinical or financial
domain was created.

### Implemented

- Patient-only dashboard, online doctor directory and appointment history.
- Appointment details scoped by the verified `PatientPortalScope`.
- Appointment-scoped versioned consent records. The API accepts consent only
  when an approved `consent_types`/`consent_document_versions` template exists;
  it records an affirmative or declined decision and links it to the canonical
  `patient_consents` record.
- Server-time check-in eligibility with appointment window, consent and
  idempotent waiting-room entry checks.
- Protected waiting-room state with no other-patient visibility.
- Session lifecycle schema for guarded sessions and participant authorization.
- Released-summary boundary; draft notes, prescriptions, media credentials and
  signaling metadata are not exposed.
- Patient portal routes for preparation, identity, consent, waiting room,
  device test, room, documents, history, summary and follow-up.
- Patient routes under `/api/v1/patient/telemedicine/*`.

### Deliberately unavailable

- No WebRTC room, SDP/ICE signaling, TURN credential, provider token or
  reusable meeting URL is generated.
- No patient can admit themselves or invoke staff clinical actions.
- No clinical encounter is marked complete by joining/leaving media.
- No fake doctor availability, queue position, fee, payment success, summary,
  prescription or document is fabricated.

The environment still needs an approved video provider/media architecture,
verified STUN/TURN infrastructure, authenticated signaling/Reverb deployment,
staff admission workflow, approved English/Myanmar consent content, and a
connected verified patient account before live consultation testing is safe.

## Verification

- PHP lint: PASS for controller and routes.
- Laravel route registration: PASS; explicit patient telemedicine routes are
  registered before generic patient foundation routes.
- Patient Portal `npm run typecheck`: PASS.
- Patient Portal `npm run build`: PASS; 72 routes generated.
- Local page smoke: PASS (`/telemedicine`, `/telemedicine/doctors`,
  `/telemedicine/appointments`, `/telemedicine/device-test`).
- Unauthenticated API smoke: PASS; protected endpoints redirect to the secure
  authentication boundary (`302`).
- Live two-party audio/video, TURN relay, Reverb signaling, provider webhooks,
  staff admission, released clinical summary and payment integration: BLOCKED/
  NOT RUN because those external services and a verified test patient are not
  connected in this environment.

Production readiness for live video is **NO-GO** until those blockers are
configured and independently verified.
