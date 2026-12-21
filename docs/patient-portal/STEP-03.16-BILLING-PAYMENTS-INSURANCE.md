# Patient Portal Step 03.16 — Billing, Payments and Insurance

## Implemented scope

- Added `PatientBillingController` as a patient-scoped read boundary over canonical Phase 19 financial tables: `patient_billing_accounts`, `patient_invoices`, `patient_invoice_items`, `payment_transactions`, `payment_allocations`, `payment_receipts`, `patient_deposits`, `patient_insurance_policies` and `insurance_claims`.
- Added billing dashboard, invoice list/detail, payment history/detail, deposits, receipts, insurance and refund-history endpoints.
- Financial records are resolved through `PatientPortalScope`; client-supplied patient, account, hospital or currency identifiers are not trusted for authorization.
- Only posted/verified/issued records are exposed. Draft, unverified and provider-pending records are not presented as successful financial state.
- Invoice PDFs and payment documents return an explicit unavailable response until private document infrastructure is configured.
- Payment intent creation and refund submission are disabled until official KBZPay/WavePay/AYA Pay contracts, credentials, server-side verification and reconciliation are configured. No fake payment success or fake receipt is generated.
- Added Patient Portal billing pages for dashboard, invoices, payments, deposits, receipts, insurance and refund history.

## Provider status

| Provider | Status |
|---|---|
| KBZPay | BLOCKED — official merchant integration/credentials not configured |
| WavePay | BLOCKED — official merchant integration/credentials not configured |
| AYA Pay | BLOCKED — official merchant integration/credentials not configured |
| Email/SMS payment delivery | BLOCKED — provider contracts not configured |

## Verification

- **PASS** — PHP lint for the billing controller and API routes.
- **PASS** — PHPUnit baseline: `1 test, 1 assertion`.
- **PASS** — Patient Portal TypeScript/build: 73 routes compiled.
- **PASS** — HTTP smoke: billing pages returned `200`; protected billing APIs returned `302` to login when unauthenticated.
- **BLOCKED** — PostgreSQL-backed billing records could not be exercised because the sandbox denied the local PostgreSQL socket and no verified patient billing account exists.
- **BLOCKED** — No payment sandbox, merchant webhook, payment reconciliation, receipt PDF or refund approval workflow was available.
- **NOT RUN** — Real-money payment, provider callback security, PostgreSQL concurrency, guardian billing revocation and browser payment E2E tests.

Production status: **NO-GO** for live payments. Read-only financial views are implemented for verified data; checkout remains disabled.
