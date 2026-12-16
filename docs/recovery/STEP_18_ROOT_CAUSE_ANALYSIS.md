# Phase 18 Root Cause Analysis

The port conflict had two causes: the user launched commands from different working directories, and `make stop` recognized only dev command strings while the running service was `next-server` under `npm run start`. The cleanup logic now verifies service cwd and configured port before adopting it, then stops the verified npm parent and child.
