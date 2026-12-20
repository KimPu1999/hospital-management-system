# Protected routes

PlatformShell checks `/auth/me` before rendering protected pages and redirects unauthorized sessions to login. The new API endpoints independently apply the platform administrator guard. Browser hydration, suspended account and MFA-required route behavior are NOT VERIFIED.
