# Protected Routes Report

Platform shell public routes are `/login` and `/forgot-password`; other pages call `/auth/me` and redirect 401/403 responses to `/login`. Backend platform endpoints require Sanctum plus platform administrator authorization. MFA-pending route handling is NOT IMPLEMENTED.
