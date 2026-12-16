# Phase 11 remaining blockers

1. Install Composer dependencies and verify `laravel/reverb` runtime compatibility.
2. Install Redis and verify Phase 10 connectivity.
3. Install `laravel-echo` and `pusher-js` legitimately in all required frontends and update lockfiles through npm.
4. Generate valid local Reverb app credentials without committing secrets.
5. Run actual Reverb handshake, private-channel authorization, broadcast queue, reconnect, tenant-isolation, and browser tests.
6. Implement and authorize remaining queue, bed, clinical worklist, messaging, dashboard, and operation-progress events.

Phase 12 must not begin until these runtime blockers are resolved.
