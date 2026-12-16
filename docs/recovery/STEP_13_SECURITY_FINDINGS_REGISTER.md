# Phase 13 security findings register

| ID | Severity | Finding | Fix/status |
|---|---|---|---|
| SEC-13-001 | High | Protected API routes had no centralized tenant membership middleware | Fixed in source; runtime blocked |
| SEC-13-002 | High | Login had no throttling or account-status enforcement | Fixed in source; runtime blocked |
| SEC-13-003 | Medium | CORS allowed all request headers | Restricted to approved headers |
| SEC-13-004 | Medium | Default hashing was bcrypt despite Argon support | Argon configurable/default |
| SEC-13-005 | Medium | Audit append-only behavior was application convention only | Trigger migration added; unapplied |
| SEC-13-006 | High | Runtime dependency/security tests cannot execute | Blocked by missing vendor/services |
