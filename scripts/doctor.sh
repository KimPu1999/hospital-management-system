#!/usr/bin/env bash
set -u
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
source "$ROOT_DIR/scripts/dev-common.sh"
load_env
pass=0; warn=0; fail=0; blocked=0
report(){ local state="$1" label="$2" detail="${3:-}"; printf '%-8s %-24s %s\n' "$state" "$label" "$detail"; case "$state" in PASS) pass=$((pass+1));; WARNING) warn=$((warn+1));; FAIL) fail=$((fail+1));; BLOCKED|NOT_INSTALLED|NOT_CONFIGURED) blocked=$((blocked+1));; esac; }
has(){ command -v "$1" >/dev/null 2>&1; }
if [[ "$(uname -s)" == Darwin ]]; then report PASS os "$(sw_vers -productVersion 2>/dev/null || true) $(uname -m)"; else report WARNING os "$(uname -s) $(uname -m)"; fi
if has df; then disk_free="$(df -Pk "$ROOT_DIR" | awk 'NR==2 {print $4}')"; report PASS disk "${disk_free:-unknown} KB free"; fi
has php && report PASS php "$(php -r 'echo PHP_VERSION;' 2>/dev/null)" || report FAIL php "Install PHP 8.2+"
has composer && report PASS composer "$(composer -V 2>/dev/null | head -1)" || report FAIL composer "Install Composer 2"
has node && report PASS node "$(node -v 2>/dev/null)" || report WARNING node "Node is required for frontends"
has npm && report PASS npm "$(npm -v 2>/dev/null)" || report WARNING npm "npm is required for frontends"
has flutter && report PASS flutter "$(flutter --version 2>/dev/null | head -1)" || report NOT_INSTALLED flutter "Flutter SDK unavailable; mobile builds blocked"
has dart && report PASS dart "$(dart --version 2>&1 | head -1)" || report NOT_INSTALLED dart "Dart SDK unavailable"
has xcodebuild && report PASS xcode "$(xcodebuild -version 2>/dev/null | head -1)" || report WARNING xcode "Xcode unavailable"
has pod && report PASS cocoapods "$(pod --version 2>/dev/null)" || report NOT_INSTALLED cocoapods "CocoaPods unavailable"
has java && report PASS java "$(java -version 2>&1 | head -1)" || report WARNING java "Java unavailable"
has make && report PASS make "$(make --version 2>/dev/null | head -1)" || report FAIL make "GNU/BSD make required"
has psql && report PASS psql "$(psql --version 2>/dev/null)" || report WARNING psql "PostgreSQL client unavailable"
has pg_isready && pg_isready -h "$DB_HOST" -p "$DB_PORT" >/dev/null 2>&1 && report PASS postgres "$DB_HOST:$DB_PORT" || report BLOCKED postgres "Not ready at $DB_HOST:$DB_PORT"
has redis-cli && redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" ping 2>/dev/null | grep -q PONG && report PASS redis "$REDIS_HOST:$REDIS_PORT" || report NOT_INSTALLED redis "redis-cli unavailable or Redis is down"
has minio && report PASS minio "$(minio --version 2>/dev/null | head -1)" || report NOT_INSTALLED minio "Optional native MinIO unavailable"
[[ -f "$ROOT_DIR/backend/artisan" ]] && report PASS artisan "backend/artisan" || report FAIL artisan "backend/artisan missing"
[[ -f "$ROOT_DIR/backend/vendor/autoload.php" ]] && report PASS laravel_vendor "Composer autoload present" || report BLOCKED laravel_vendor "Run make install"
for app in frontend platform-admin patient-portal; do [[ -f "$ROOT_DIR/$app/package.json" ]] || { report FAIL "$app manifest" "package.json missing"; continue; }; [[ -x "$ROOT_DIR/$app/node_modules/.bin/next" ]] && report PASS "$app deps" "Next.js installed" || report BLOCKED "$app deps" "Run make install"; done
[[ -f "$ROOT_DIR/.env" ]] && report PASS root_env ".env present" || report NOT_CONFIGURED root_env "Run make setup"
[[ -f "$ROOT_DIR/backend/.env" ]] && report PASS backend_env "backend/.env present" || report NOT_CONFIGURED backend_env "Run make setup"
for app in frontend platform-admin patient-portal; do [[ -f "$ROOT_DIR/$app/.env.local" ]] && report PASS "$app env" ".env.local present" || report WARNING "$app env" ".env.local will be created by setup"; done
ports=("$API_PORT" "$HOSPITAL_PORT" "$PLATFORM_PORT" "$PATIENT_PORT" "${REVERB_SERVER_PORT:-${REVERB_PORT:-8080}}" "${MINIO_API_PORT:-9000}" "${MINIO_CONSOLE_PORT:-9001}"); duplicate=0
for i in "${!ports[@]}"; do for j in "${!ports[@]}"; do [[ "$i" -lt "$j" && "${ports[$i]}" == "${ports[$j]}" ]] && duplicate=1; done; done
[[ "$duplicate" == 0 ]] && report PASS ports "configured ports are unique" || report FAIL ports "duplicate configured port values"
printf '\nSummary: PASS=%s WARNING=%s BLOCKED=%s FAIL=%s\n' "$pass" "$warn" "$blocked" "$fail"
(( fail == 0 ))
