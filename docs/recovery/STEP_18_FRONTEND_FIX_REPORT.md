# Frontend Fix Report

The startup ownership fix is implemented in `scripts/dev-common.sh`. It recognizes `next start` and `next-server` only when cwd and configured port match, and stops the verified npm parent. No application data or source route was replaced.
