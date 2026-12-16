# Bug Fix Report

- Fixed misleading fallback `/api/v1/ready`: it now returns HTTP 503 and `APPLICATION_NOT_READY` when Laravel/PostgreSQL/Redis are not verified.
- Preserved explicit fallback runtime metadata in `/api/v1/health`.
- Unified startup now verifies process ownership with PID, command, working directory and service port.
- Repeated `make dev` reuses verified MEDICORE processes and removes only dead PID files.
- Unrelated port owners are reported and never terminated.
- Partial startup cleanup stops only processes started by that invocation.
- Frontend API clients safely parse non-JSON errors.
