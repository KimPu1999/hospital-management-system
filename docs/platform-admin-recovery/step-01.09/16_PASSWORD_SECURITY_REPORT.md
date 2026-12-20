# Password security

Password change/reset validation requires 12–128 characters and uses Laravel hashing. Passwords are hidden from the user resource and never returned by recovered APIs. Argon2id parameter verification and compromised-credential workflow were not measured. Status: PARTIAL.
