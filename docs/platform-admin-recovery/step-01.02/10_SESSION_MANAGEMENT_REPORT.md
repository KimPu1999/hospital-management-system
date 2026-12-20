# Session Management Report

Laravel uses Redis sessions with HttpOnly, SameSite-lax local cookies. Login records a hashed custom session reference where the custom table is available; logout invalidates Laravel session and revokes the custom session; reset password revokes active custom sessions. Active session listing reads sanitized metadata only. Browser expiry and concurrent-session behavior are NOT VERIFIED.
