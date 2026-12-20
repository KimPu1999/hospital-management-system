# Brute Force Protection

AuthController applies a 5-attempt login rate limit keyed by email/IP and returns generic 429/401 responses. Redis failure fallback and progressive multi-signal detection were not verified.
