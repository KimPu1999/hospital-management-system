# Phase 13 authentication security

Login now uses generic failure messages, bounded rate limiting, active/suspended/deactivated account checks, last-login tracking, and security events. Sanctum token expiration is configured to 480 minutes. Runtime login/logout/session tests are **BLOCKED**.
