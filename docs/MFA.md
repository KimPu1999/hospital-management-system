# MFA

TOTP, recovery-code, challenge, and policy tables are included in migration `0002_phase03_security_foundation.sql`. TOTP secrets must be encrypted before persistence; recovery codes must be hashed and consumed once. QR generation and challenge verification are not yet implemented.

