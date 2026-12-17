# Frontend/backend integration report

## Findings

The three clients (`frontend`, `platform-admin`, and `patient-portal`) use the same API contract pattern and `credentials: include`. Their source defaults previously used `127.0.0.1`; they now consistently use `http://localhost:8000/api/v1`, matching the browser origins documented for local development. Existing `.env.local` files remain user-owned and were not overwritten.

`LiveWorkspace` keeps failed requests in an unavailable state and does not render an empty successful list. Login preserves server error status and message handling. Safe GET requests now have one bounded retry; mutations are never retried automatically.

## Verification

- PHP syntax check for all backend app/config/routes files: PASS.
- TypeScript checks for all three Next.js apps: PASS.
- Actual browser/API integration: BLOCKED because Laravel dependencies are not installed and port 8000 is not serving.
- Authentication, tenant context, CRUD persistence, and module data: NOT CLAIMED; they require the running API and database-backed Laravel tests.
