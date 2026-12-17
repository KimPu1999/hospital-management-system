# MEDICORE Authentication Report

PASS: stateful Sanctum CSRF initialization, Redis session storage, staff login, patient portal login, and local password hash verification. Local development password policy is 8–12 characters and development reset/provision commands use environment variables without logging passwords.

NOT VERIFIED: real email verification, MFA challenge, password-delivery email, device management, and all browser refresh/logout workflows. These require configured delivery/integration services and browser automation.
