# Dashboard API

Added `GET /api/v1/platform/dashboard/overview` and `GET /api/v1/platform/workspace/overview`. Both require Sanctum authentication and platform administrator authorization. Responses include metric availability, scope, timezone, freshness and request ID.

