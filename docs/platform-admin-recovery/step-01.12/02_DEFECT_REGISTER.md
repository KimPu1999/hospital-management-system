# Step 01.12 Defect Register

- SYS-001 — No Platform Admin System Health page/API: fixed with `/system-health` and `/api/v1/platform/system/overview`.
- SYS-002 — Health/readiness were not represented in the platform control plane: fixed with real bounded PostgreSQL/Redis probes and explicit status semantics.
- SYS-003 — Next `.next` artifact race caused missing `routes-manifest.json`: generated output was cleared and a clean production build passed.
- SYS-004 — Independent collector, worker heartbeat, Reverb, storage, alerting and incident evidence unavailable: documented as blocked; no fake healthy status added.
