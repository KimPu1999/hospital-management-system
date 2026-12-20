# Laravel API

Added: `GET /platform/identity/overview`, `GET /platform/users`, `GET /platform/users/{id}`, and `PATCH /platform/users/{id}` under Sanctum and platform-admin authorization. Profile update uses validation, a transaction and audit logging. Contracts are documented by the controller response shape.
