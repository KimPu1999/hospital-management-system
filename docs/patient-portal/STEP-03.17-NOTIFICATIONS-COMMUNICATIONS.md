# Patient Portal Step 03.17 — Notifications and Communications

## Implemented scope

- Added `PatientCommunicationsController` with patient-account-scoped notification inbox, unread count, read/unread/archive actions and safe minimum-necessary summaries.
- Added notification preference retrieval/update using the existing `patient_notification_preferences` table. In-app is the only enabled channel in this environment; email, SMS and web push are explicitly `not_configured`.
- Added secure conversation listing/detail and membership checks over canonical `conversations`, `conversation_participants` and `messages` tables. Arbitrary staff messaging and message creation remain disabled until hospital recipient-routing services are configured.
- Added published public hospital announcements from approved CMS pages only; drafts, private content and expired content are excluded.
- Added header notification bell with unread count and portal routes for notification filters/history/preferences/reminders/consent, messages, announcements and related detail views.
- Reused existing notification outbox, recipient, delivery and device-token schema. No competing notification persistence system was created.

## Privacy boundaries

- Notification payload bodies are not exposed to the patient inbox by default; the response contains category, status, timestamp and a generic safe summary.
- No diagnosis, laboratory value, medication name, ward/bed location, payment amount, provider credential or private message body is placed in external notification payloads.
- Every read, action and conversation lookup is scoped to the verified portal account and tenant.
- Secure messaging is clearly non-emergency and does not promise response times or clinical supervision.
- Realtime, email, SMS, push and staff reply delivery are not claimed as working without configured infrastructure.

## Verification

- **PASS** — PHP lint for the communications controller and API routes.
- **PASS** — PHPUnit baseline: `1 test, 1 assertion`.
- **PASS** — Patient Portal TypeScript/build: 73 routes compiled.
- **PASS** — HTTP smoke: notification, messages and announcement pages returned `200`; protected APIs returned `302` to login when unauthenticated.
- **BLOCKED** — PostgreSQL notification/conversation records could not be exercised because the local PostgreSQL socket was denied and no verified portal account exists.
- **BLOCKED** — Redis, queue worker, scheduler, Reverb private-channel authorization, email, SMS, push and attachment scanning were not available for a verified end-to-end run.
- **NOT RUN** — Browser notification E2E, provider delivery callbacks, guardian revocation during delivery, attachment security, reconnect recovery and mobile screenshot matrix.

Production status: **NO-GO** for external delivery or emergency communication. In-app authorized foundation is present; unavailable channels remain disabled.
