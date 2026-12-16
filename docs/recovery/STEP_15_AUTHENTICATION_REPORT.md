# Phase 15 authentication

Mobile authentication uses Laravel token login and platform secure storage. Passwords are never stored. Logout revokes the server token through the canonical endpoint and deletes the local token. Runtime Sanctum/device verification is **BLOCKED**.
