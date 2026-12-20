# Laravel API

Added `GET /api/v1/platform/analytics/overview`. It requires the existing platform administrator guard, validates date ranges, returns metrics/trends/definitions/freshness and marks unsupported sources explicitly. PHP lint and route registration pass. The authenticated smoke test now passes after adding web session middleware and correcting the Carbon class import.
