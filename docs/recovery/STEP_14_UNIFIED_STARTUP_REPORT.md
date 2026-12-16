# Phase 14 unified startup report

`make dev` remains the single native startup command for Laravel, three Next.js applications, queue, Reverb, scheduler, and optional managed Redis. It verifies Laravel/vendor/frontend prerequisites, checks ports, removes only stale generated Next output, uses ownership checks, and cleans only services started by the invocation. Full startup is **BLOCKED** by missing vendor/Redis/PostgreSQL runtime.
