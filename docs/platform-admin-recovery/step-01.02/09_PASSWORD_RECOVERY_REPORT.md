# Password Recovery Report

Forgot/reset endpoints are now controller-backed, validate input, rate-limit forgot requests, revoke active sessions after a successful reset and audit reset events. The configured Laravel `log` mailer is treated as non-delivery; forgot-password returns `503 PASSWORD_RECOVERY_NOT_CONFIGURED` rather than claiming email delivery. End-to-end reset delivery is BLOCKED until a trusted local mail service is configured.
