# Phase 01 Critical Bug Fix Report

## Confirmed fix

Concurrent `next dev` and `next build` wrote the same application `.next` directory. This caused missing webpack chunks and `routes-manifest.json`, then hospital port 3000 timed out. Added `scripts/build.sh`, changed `Makefile` `build` target, and verified clean sequential builds for all three apps.

## Verification

`make typecheck`, `make build`, fresh CSRF/login tests, HTTP page checks, and `make health` passed after the fix. No backend source, vendor files, database records, APP_KEY, or credentials were reset.
