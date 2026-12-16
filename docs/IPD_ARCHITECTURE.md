# IPD architecture

Phase 12 adds separate inpatient admission, ward, room, bed, reservation, allocation, encounter, care-team, transfer, discharge, housekeeping, and billing boundaries. Clinical encounter status, physical bed occupancy, readiness, maintenance, infection-control restrictions, and financial status are intentionally separate.

PostgreSQL is authoritative for bed eligibility and allocation. Active-bed and active-encounter partial unique indexes provide a database guard; production allocation services must still use transactions, row locks, idempotency keys, and HTTP 409 conflict responses.
