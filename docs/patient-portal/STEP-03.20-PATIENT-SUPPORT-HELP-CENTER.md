# MEDICORE Patient Portal — Step 03.20

## Patient support, help center and hospital service requests

Implemented a patient-scoped support boundary over the existing support,
secure messaging and CMS tables. The patient account can see only its own
verified patient/dependent support records.

### Implemented

- Support dashboard with real ticket counts and recent activity.
- Approved support category list, ticket creation, visible ticket reference,
  scoped idempotency, public replies, close and reopen transitions.
- Public-only help article and FAQ reads from published CMS/knowledge content.
- Patient feedback submission/history and confidential complaint submission /
  read boundary.
- Support pages for tickets, help center, FAQs, service areas, billing,
  appointments, documents, technical support, feedback, surveys, complaints,
  history and family scope.
- Routes under `/api/v1/patient/support/*` and `/support/*`.
- Generic patient foundation routes for support tickets were removed from the
  conflicting path set so the explicit Phase 42 controller handles these URLs.

### Safety boundaries

- Support cannot change appointments, invoices, payments, prescriptions,
  clinical records or queue position.
- Internal staff notes and grievance investigation details are not returned.
- Attachments, survey templates, complaint messaging, department routing and
  realtime support delivery remain explicitly unavailable until their approved
  private workflows are configured.
- No hospital hours, fees, medical advice, staff replies or ticket counts are
  fabricated.

## Verification

- PHP lint: PASS.
- PHPUnit: PASS (`1 test, 1 assertion`).
- Explicit support route registration: PASS.
- Patient Portal TypeScript: PASS.
- PostgreSQL support data, private attachment scanning, Redis/Reverb delivery,
  staff assignment and verified patient ticket E2E: BLOCKED/NOT RUN because
  the environment has no connected verified patient account and staff support
  workflow.
