# Security report

Platform endpoints use Sanctum and the existing platform administrator authorization check. No tenant UUID is required for platform overview. Patient records are excluded. Negative IDOR, permission-matrix, cache and private-channel tests are NOT VERIFIED.

