#!/usr/bin/env bash
set -u
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
STATE_DIR="$ROOT_DIR/.medicore-dev"
LOG_DIR="$STATE_DIR/logs"
ENV_FILE="${MEDICORE_ENV_FILE:-$ROOT_DIR/.env}"
mkdir -p "$LOG_DIR"
load_env() {
  local key value line had_api="${MEDICORE_API_PORT+x}" value_api="${MEDICORE_API_PORT-}" had_hospital="${MEDICORE_HOSPITAL_PORT+x}" value_hospital="${MEDICORE_HOSPITAL_PORT-}" had_platform="${MEDICORE_PLATFORM_PORT+x}" value_platform="${MEDICORE_PLATFORM_PORT-}" had_patient="${MEDICORE_PATIENT_PORT+x}" value_patient="${MEDICORE_PATIENT_PORT-}" had_api_url="${NEXT_PUBLIC_API_URL+x}" value_api_url="${NEXT_PUBLIC_API_URL-}"
  if [[ -f "$ENV_FILE" ]]; then
    while IFS= read -r line || [[ -n "$line" ]]; do
      line="${line#${line%%[![:space:]]*}}"
      [[ -z "$line" || "${line:0:1}" == '#' || "$line" != *=* ]] && continue
      key="${line%%=*}"; value="${line#*=}"
      [[ "$key" =~ ^[A-Za-z_][A-Za-z0-9_]*$ ]] || continue
      export "$key=$value"
    done < "$ENV_FILE"
  fi
  if [[ "$had_api" == x ]]; then MEDICORE_API_PORT="$value_api"; fi
  if [[ "$had_hospital" == x ]]; then MEDICORE_HOSPITAL_PORT="$value_hospital"; fi
  if [[ "$had_platform" == x ]]; then MEDICORE_PLATFORM_PORT="$value_platform"; fi
  if [[ "$had_patient" == x ]]; then MEDICORE_PATIENT_PORT="$value_patient"; fi
  if [[ "$had_api_url" == x ]]; then NEXT_PUBLIC_API_URL="$value_api_url"; fi
  API_PORT="${MEDICORE_API_PORT:-${API_PORT:-8000}}"; API_HOST="${MEDICORE_API_HOST:-${API_HOST:-127.0.0.1}}"; HOSPITAL_PORT="${MEDICORE_HOSPITAL_PORT:-${HOSPITAL_PORT:-3000}}"; PLATFORM_PORT="${MEDICORE_PLATFORM_PORT:-${PLATFORM_PORT:-3001}}"; PATIENT_PORT="${MEDICORE_PATIENT_PORT:-${MEDICORE_PORTAL_PORT:-${PATIENT_PORT:-3002}}}"
  DB_HOST="${DB_HOST:-127.0.0.1}"; DB_PORT="${MEDICORE_POSTGRES_PORT:-${DB_PORT:-5433}}"; REDIS_HOST="${REDIS_HOST:-127.0.0.1}"; REDIS_PORT="${MEDICORE_REDIS_PORT:-${REDIS_PORT:-6379}}"; MEDICORE_START_REDIS="${MEDICORE_START_REDIS:-false}"
}
pid_file(){ echo "$STATE_DIR/$1.pid"; }
log_file(){ echo "$LOG_DIR/$1.log"; }
port_owner(){ command -v lsof >/dev/null 2>&1 && lsof -nP -iTCP:"$1" -sTCP:LISTEN -t 2>/dev/null | head -1 || true; }
process_command(){ ps -p "$1" -o command= 2>/dev/null | sed 's/^[[:space:]]*//' || true; }
process_cwd(){ command -v lsof >/dev/null 2>&1 && lsof -a -p "$1" -d cwd -Fn 2>/dev/null | sed -n 's/^n//p' | head -1 || true; }
process_executable(){ command -v lsof >/dev/null 2>&1 && lsof -a -p "$1" -d txt -Fn 2>/dev/null | sed -n 's/^n//p' | head -1 || true; }
process_listening_socket(){ command -v lsof >/dev/null 2>&1 && lsof -a -p "$1" -iTCP -sTCP:LISTEN -Fn 2>/dev/null | sed -n 's/^n//p' | head -1 || true; }
service_cwd(){ case "$1" in api) echo "$ROOT_DIR";; hospital) echo "$ROOT_DIR/frontend";; platform) echo "$ROOT_DIR/platform-admin";; patient) echo "$ROOT_DIR/patient-portal";; queue|reverb|scheduler|redis) echo "$ROOT_DIR";; esac; }
pid_matches_service(){
  local name="$1" pid="$2" command cwd executable expected port
  [[ "$pid" =~ ^[0-9]+$ ]] || return 1
  port="$(service_port "$name")"
  if ! kill -0 "$pid" 2>/dev/null; then
    [[ -n "$port" && "$(port_owner "$port")" == "$pid" ]] || return 1
  fi
  command="$(process_command "$pid")"; cwd="$(process_cwd "$pid")"; executable="$(process_executable "$pid")"; expected="$(service_cwd "$name")"; port="$(service_port "$name")"
  case "$name" in
    api) { [[ -n "$command" ]] && [[ "$command" == *"php -S ${API_HOST}:${API_PORT}"* && ( "$cwd" == "$ROOT_DIR" || "$cwd" == "$ROOT_DIR/backend/public" ) && "$(port_owner "$port")" == "$pid" ]]; } || { [[ -n "$command" && "$command" == *"resources/server.php"* && ( "$cwd" == "$ROOT_DIR" || "$cwd" == "$ROOT_DIR/backend/public" ) && "$(port_owner "$port")" == "$pid" ]]; } || { [[ -n "$command" && "$command" == *"artisan serve"* && "$cwd" == "$ROOT_DIR" && -n "$(port_owner "$port")" ]]; } || { [[ -z "$command" && "$executable" == */php* && ( "$cwd" == "$ROOT_DIR" || "$cwd" == "$ROOT_DIR/backend/public" ) && "$(port_owner "$port")" == "$pid" ]]; } ;;
    hospital) { [[ -n "$command" ]] && [[ "$command" == *"npm run dev"* || "$command" == *"next dev"* || "$command" == *"npm run start"* || "$command" == *"next start"* || "$command" == *"next-server"* ]] && [[ "$cwd" == "$expected" ]]; } || { [[ -z "$command" && "$executable" == */node* && "$cwd" == "$expected" && "$(port_owner "$port")" == "$pid" ]]; } ;;
    platform) { [[ -n "$command" ]] && [[ "$command" == *"npm run dev"* || "$command" == *"next dev"* || "$command" == *"npm run start"* || "$command" == *"next start"* || "$command" == *"next-server"* ]] && [[ "$cwd" == "$expected" ]]; } || { [[ -z "$command" && "$executable" == */node* && "$cwd" == "$expected" && "$(port_owner "$port")" == "$pid" ]]; } ;;
    patient) { [[ -n "$command" ]] && [[ "$command" == *"npm run dev"* || "$command" == *"next dev"* || "$command" == *"npm run start"* || "$command" == *"next start"* || "$command" == *"next-server"* ]] && [[ "$cwd" == "$expected" ]]; } || { [[ -z "$command" && "$executable" == */node* && "$cwd" == "$expected" && "$(port_owner "$port")" == "$pid" ]]; } ;;
    queue) [[ "$command" == *"artisan queue:work"* && "$cwd" == "$expected" ]] ;;
    reverb) [[ "$command" == *"artisan reverb:start"* && "$cwd" == "$expected" ]] ;;
    scheduler) [[ "$command" == *"artisan schedule:work"* && "$cwd" == "$expected" ]] ;;
    redis) { [[ "$command" == *"redis-server"* && ( "$command" == *"--port ${REDIS_PORT}"* || "$(port_owner "$port")" == "$pid" ) ]]; } || { [[ -z "$command" && "$executable" == */redis-server && "$(port_owner "$port")" == "$pid" ]]; } ;;
    *) return 1 ;;
  esac
}
pid_matches_any_medicore_service(){
  local name="$1" pid="$2" command cwd executable socket expected
  [[ "$pid" =~ ^[0-9]+$ ]] || return 1
  command="$(process_command "$pid")"; cwd="$(process_cwd "$pid")"; executable="$(process_executable "$pid")"; socket="$(process_listening_socket "$pid")"; expected="$(service_cwd "$name")"
  case "$name" in
    api) { [[ "$command" == *"php -S "* && ( "$cwd" == "$ROOT_DIR" || "$cwd" == "$ROOT_DIR/backend/public" ) && -n "$socket" ]]; } || { [[ "$command" == *"resources/server.php"* && ( "$cwd" == "$ROOT_DIR" || "$cwd" == "$ROOT_DIR/backend/public" ) && -n "$socket" ]]; } || { [[ "$command" == *"artisan serve"* && "$cwd" == "$ROOT_DIR" && -n "$socket" ]]; } || { [[ -z "$command" && "$executable" == */php* && ( "$cwd" == "$ROOT_DIR" || "$cwd" == "$ROOT_DIR/backend/public" ) && -n "$socket" ]]; } ;;
    hospital|platform|patient) { [[ "$command" == *"npm run dev"* || "$command" == *"next dev"* || "$command" == *"npm run start"* || "$command" == *"next start"* ]] && [[ "$cwd" == "$expected" ]]; } || { [[ -z "$command" && "$executable" == */node* && "$cwd" == "$expected" && -n "$socket" ]]; } ;;
    queue) [[ "$command" == *"artisan queue:work"* && "$cwd" == "$expected" ]] ;;
    reverb) [[ "$command" == *"artisan reverb:start"* && "$cwd" == "$expected" ]] ;;
    scheduler) [[ "$command" == *"artisan schedule:work"* && "$cwd" == "$expected" ]] ;;
    redis) [[ "$command" == *"redis-server"* || "$executable" == */redis-server ]] && [[ -n "$socket" ]] ;;
    *) return 1 ;;
  esac
}
service_port(){ case "$1" in api) echo "$API_PORT";; hospital) echo "$HOSPITAL_PORT";; platform) echo "$PLATFORM_PORT";; patient) echo "$PATIENT_PORT";; reverb) echo "${REVERB_SERVER_PORT:-${REVERB_PORT:-8080}}";; redis) echo "$REDIS_PORT";; *) echo '';; esac; }
pid_file_pid(){ local pf; pf="$(pid_file "$1")"; [[ -f "$pf" ]] && tr -d '[:space:]' <"$pf" || true; }
managed_pid(){ local name="$1" pid; pid="$(pid_file_pid "$name")"; if pid_matches_service "$name" "$pid"; then echo "$pid"; return 0; fi; return 1; }
adopt_port_process(){
  local name="$1" port="$2" owner
  [[ -n "$port" ]] || return 1
  owner="$(port_owner "$port")"
  if [[ -n "$owner" ]] && pid_matches_service "$name" "$owner"; then
    echo "$owner" >"$(pid_file "$name")"
    echo "Adopted existing MEDICORE $name process (PID $owner) on port $port."
    return 0
  fi
  # Queue, Reverb, and scheduler do not expose a TCP port. Adopt an already
  # running process only when its command and working directory pass the
  # same strict service matcher used for port-backed services.
  if [[ -z "$port" ]]; then
    while read -r owner; do
      [[ "$owner" =~ ^[0-9]+$ ]] || continue
      if pid_matches_service "$name" "$owner"; then
        echo "$owner" >"$(pid_file "$name")"
        echo "Adopted existing MEDICORE $name process (PID $owner)."
        return 0
      fi
    done < <(ps -axo pid= 2>/dev/null)
  fi
  return 1
}
require_free_port(){
  local name="$1" port="$2" owner
  owner="$(port_owner "$port")"
  [[ -z "$owner" ]] && return 0
  if pid_matches_service "$name" "$owner"; then
    echo "$name port $port is already owned by MEDICORE PID $owner; reusing it."
    return 0
  fi
  echo "ERROR: $name port $port is occupied by an unrelated process (PID $owner). Change the MEDICORE_*_PORT value; it was not terminated." >&2
  return 1
}
stop_managed_service(){
  local name="$1" pid pf port owner parent parent_command parent_cwd expected
  pf="$(pid_file "$name")"; pid="$(pid_file_pid "$name")"
  # Older/dev processes may predate PID-file creation. Adopt only when the
  # configured service port and full ownership checks identify this service.
  if [[ -z "$pid" ]]; then
    port="$(service_port "$name")"
    owner="$(port_owner "$port")"
    if [[ -n "$owner" ]] && pid_matches_service "$name" "$owner"; then
      pid="$owner"
      echo "$pid" >"$pf"
      echo "Adopted verified MEDICORE $name process (PID $pid) for shutdown."
    fi
  fi
  if [[ -z "$pid" ]]; then rm -f "$pf"; return 0; fi
  if pid_matches_service "$name" "$pid"; then
    # npm scripts leave a parent process behind when only the listening
    # next-server child is stopped. Stop that parent only when it is the
    # expected MEDICORE app directory and a known Next command.
    if [[ "$name" == hospital || "$name" == platform || "$name" == patient ]]; then
      parent="$(ps -p "$pid" -o ppid= 2>/dev/null | tr -d '[:space:]')"
      parent_command="$(process_command "$parent")"
      parent_cwd="$(process_cwd "$parent")"
      expected="$(service_cwd "$name")"
      if [[ "$parent" =~ ^[0-9]+$ && "$parent" != 1 && "$parent_cwd" == "$expected" && ( "$parent_command" == *"npm run dev"* || "$parent_command" == *"npm run start"* || "$parent_command" == *"next dev"* || "$parent_command" == *"next start"* ) ]]; then
        kill "$parent" 2>/dev/null || true
        echo "Stopped MEDICORE $name parent (PID $parent)"
      fi
    fi
    kill "$pid" 2>/dev/null || true
    echo "Stopped MEDICORE $name (PID $pid)"
  elif kill -0 "$pid" 2>/dev/null; then
    echo "Refused to stop PID $pid for $name: ownership check failed; PID file removed." >&2
  else
    echo "Removed stale MEDICORE $name PID file"
  fi
  rm -f "$pf"
}
MEDICORE_START_RESULT=''
start_managed(){
  local name="$1" cwd="$2" logfile="$3"; shift 3; local pf pid
  pf="$(pid_file "$name")"; pid="$(pid_file_pid "$name")"
  if pid_matches_service "$name" "$pid"; then echo "$name already running (PID $pid)"; MEDICORE_START_RESULT='reused'; return 0; fi
  if [[ -n "$pid" ]] && kill -0 "$pid" 2>/dev/null; then
    if pid_matches_any_medicore_service "$name" "$pid"; then
      echo "Removing stale MEDICORE $name PID file for a process using a different configuration; leaving PID $pid running." >&2
      rm -f "$pf"
    else
      echo "ERROR: $name PID file points to an unrelated process (PID $pid); refusing to stop it." >&2; return 1
    fi
  fi
  if adopt_port_process "$name" "$(service_port "$name")"; then MEDICORE_START_RESULT='reused'; return 0; fi
  rm -f "$pf"
  (
    cd "$cwd" || exit 1
    nohup "$@" </dev/null >>"$logfile" 2>&1 &
    child_pid=$!
    echo "$child_pid" >"$pf"
  )
  # Next.js may need a full compile before it opens its listener on a clean
  # workspace. Keep the PID and port ownership check bounded but long enough
  # for that first compilation to finish.
  for _ in {1..45}; do
    pid="$(pid_file_pid "$name")"
    if [[ -n "$pid" ]] && pid_matches_service "$name" "$pid"; then break; fi
    sleep 1
  done
  pid="$(pid_file_pid "$name")"
  if [[ -z "$pid" ]] || ! pid_matches_service "$name" "$pid"; then echo "ERROR: $name failed ownership verification; inspect $logfile" >&2; rm -f "$pf"; return 1; fi
  echo "$name started (PID $pid)"; MEDICORE_START_RESULT='started'
}
