# Phase 14 service inventory

| Service | Default | Manager | Current evidence |
|---|---:|---|---|
| Laravel API | 8000 | `dev.sh` | Blocked: vendor missing |
| Hospital frontend | 3000 | `dev.sh` | Dependencies present |
| Platform admin | 3001 | `dev.sh` | Dependencies present |
| Patient portal | 3002 | `dev.sh` | Dependencies present |
| PostgreSQL | 5433 | external/native | Blocked: not ready |
| Redis | 6379 | `redis.sh` | Not installed |
| Reverb | 8080 | `dev.sh`/individual | Blocked: Laravel runtime |
| MinIO | 9000/9001 | `minio.sh` | Not installed |
| Queue/scheduler | n/a | `dev.sh` | Blocked: Laravel runtime |
