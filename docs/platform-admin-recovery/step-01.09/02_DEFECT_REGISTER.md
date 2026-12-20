# Defect register

| ID | Severity | Finding | Fix/evidence |
|---|---|---|---|
| IAM-001 | High | Platform user directory had no usable route; `/users` returned an empty placeholder. | Added `/platform/users`, identity metrics and user detail; lint/typecheck pass. |
| IAM-002 | High | No verified central authorization resolver or role/permission mutation service exists. | Not fabricated; privileged mutation remains unavailable. |
| IAM-003 | Medium | Identity dashboard was absent from Platform Admin navigation. | Added Users page with PostgreSQL metrics. |
| IAM-004 | High | Invitation, approval, session-revocation and MFA administrative workflows are not proven end-to-end. | Reported NOT VERIFIED/NO-GO; no unsafe UI claim. |
