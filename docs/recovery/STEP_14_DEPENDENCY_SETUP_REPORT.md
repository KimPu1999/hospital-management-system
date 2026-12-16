# Phase 14 dependency setup report

`make setup` safely initializes missing root/backend/frontend env files and delegates to `make install` behavior. `make install` uses Composer and `npm ci` when lockfiles exist, without `--ignore-platform-reqs` or automatic system package installation. Runtime installation remains **BLOCKED** by dependency/network prerequisites.
