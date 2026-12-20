# Session management

The existing `sessions` table records safe metadata and AuthController lists active sessions. The user detail endpoint returns safe session metadata only, not bearer tokens. Idle/absolute expiration and session assurance enforcement were not runtime verified.
