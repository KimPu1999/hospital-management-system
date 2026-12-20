# Performance report

Server-side pagination prevents unbounded directory loads and allowlisted sorting avoids arbitrary SQL expressions. p95 latency, query plans, N+1 analysis, LCP/INP/CLS and Redis behavior are NOT VERIFIED under workload.

