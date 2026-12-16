# Double-booking prevention

The schema provides idempotency keys, indexed appointment scopes, holds, and check-in uniqueness. PostgreSQL transaction/locking and exclusion-constraint implementation remains required before live booking.

