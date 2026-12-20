# Platform Administrator Authentication Guide

1. Start Laravel API and Platform Admin with the existing project scripts.
2. Open `/login` on port 3001.
3. Use an explicitly configured development account; do not use hardcoded credentials.
4. The browser initializes CSRF automatically before credential submission.
5. Only an account with the `platform_administrator` role can load platform data.
6. If mail is not configured, password recovery correctly reports unavailable rather than pretending delivery.
7. MFA is not ready for privileged use until a maintained TOTP provider and enrollment/challenge workflow are installed and tested.
