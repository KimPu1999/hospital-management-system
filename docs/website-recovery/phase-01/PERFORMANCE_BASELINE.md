# Phase 01 Performance Baseline

Single local HTTP samples: `/api/v1/health` 0.208s; `/api/v1/ready` 0.388s; hospital `/` 0.104s; platform `/` 0.194s; patient `/login` 0.096s. These are not p95 benchmarks.

No load test, LCP, INP, CLS, N+1 analysis, or browser memory measurement was claimed. The confirmed `.next` cache corruption was fixed with a serialized build guard in `scripts/build.sh`.
