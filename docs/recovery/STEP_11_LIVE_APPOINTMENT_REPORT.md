# Phase 11 live appointment

Appointment create and status-transition controllers now dispatch after-commit appointment events with tenant/hospital-scoped private channels. Reverb queue execution and client refresh behavior are **BLOCKED**.
