# Password recovery

Forgot/reset endpoints use generic responses in the API contract to prevent account enumeration. Reset tokens are modeled as hashed, expiring, single-use records. Mail delivery, token generation, and password broker execution remain unverified.

