# Protected Routes Report

All non-auth shell routes call `/auth/me` before rendering and redirect 401/403 to `/login`. Backend routes independently require Sanctum and platform role authorization. MFA-pending and granular permission route states remain NOT IMPLEMENTED/NOT VERIFIED.
