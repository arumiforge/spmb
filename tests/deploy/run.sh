#!/usr/bin/env bash
# Tests for the server CLI (deploy/server/spmb and deploy/server/check-app). No dependencies beyond bash, git,
# openssl and coreutils: docker and curl are fakes (tests/deploy/fakes), SPMB_ROOT is a temporary directory and
# SPMB_SRC a temporary git repository.
#
#   bash tests/deploy/run.sh            all tests
#   bash tests/deploy/run.sh deploy     only tests whose name contains "deploy"
set -uo pipefail

HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO="$(cd "$HERE/../.." && pwd)"
SPMB="$REPO/deploy/server/spmb"
CHECK_APP="$REPO/deploy/server/check-app"
FILTER="${1:-}"

PASSED=0
FAILED=0
FAILED_NAMES=()

# ---------------------------------------------------------------------------------------------------------------
# Fixture and assertions (each test runs in its own subshell)

setup() {
    W="$(mktemp -d "${TMPDIR:-/tmp}/spmb-deploy-test.XXXXXX")"
    export SPMB_ROOT="$W/root"
    export SPMB_SRC="$W/src"
    export SPMB_PORTS_FILE="$W/PORTS"
    export FAKE_LOG="$W/calls.log"
    export FAKE_DOCKER_ROOT="$W"
    export SPMB_FETCH=0
    export SPMB_UP_TRIES=2
    export SPMB_UP_DELAY=0
    export PATH="$HERE/fakes:$PATH"
    unset FAKE_UP_FAIL_TAG FAKE_UP_RC FAKE_KESEHATAN FAKE_PS FAKE_EXISTING_SLUGS FAKE_MIGRATE_RC SPMB_USE_JQ
    mkdir -p "$SPMB_ROOT"
    : >"$FAKE_LOG"
    make_src
    trap 'rm -rf "$W"' EXIT
}

git_q() {
    git -C "$SPMB_SRC" -c user.name=test -c user.email=test -c commit.gpgsign=false "$@" >/dev/null
}

make_src() {
    mkdir -p "$SPMB_SRC/deploy/server"
    git_q init -q
    cat >"$SPMB_SRC/deploy/app.env.example" <<'EOF'
# test template
SPMB_ENV=
SPMB_TAG=
SPMB_PORT=
SPMB_IMAGE=ghcr.io/arumiforge/spmb
SPMB_OPS_INGEST=0
SPMB_DEMO_SCHOOLS=
APP_ENV=production
APP_KEY=CHANGE_ME
DB_PASSWORD=CHANGE_ME
DB_ROOT_PASSWORD=CHANGE_ME
REDIS_PASSWORD=CHANGE_ME
MAIL_HOST=
EOF
    echo "services: {}" >"$SPMB_SRC/deploy/compose.yaml"
    echo "services: {}" >"$SPMB_SRC/deploy/compose.ops.yaml"
    printf 'POSTGRES_VERSION=18\nVALKEY_VERSION=9\n' >"$SPMB_SRC/stack.env"
    echo "not in a release" >"$SPMB_SRC/README.md"
    git_q add -A
    git_q commit -q -m one
    TAG1="$(git -C "$SPMB_SRC" rev-parse HEAD | cut -c1-12)"
    echo "# two" >>"$SPMB_SRC/deploy/compose.yaml"
    git_q commit -q -am two
    TAG2="$(git -C "$SPMB_SRC" rev-parse HEAD | cut -c1-12)"
    echo "# three" >>"$SPMB_SRC/deploy/compose.yaml"
    git_q commit -q -am three
    TAG3="$(git -C "$SPMB_SRC" rev-parse HEAD | cut -c1-12)"
    echo "# four" >>"$SPMB_SRC/deploy/compose.yaml"
    git_q commit -q -am four
    TAG4="$(git -C "$SPMB_SRC" rev-parse HEAD | cut -c1-12)"
}

fail() {
    echo "    FAIL: $*"
    exit 1
}

assert_eq() {
    [ "$1" = "$2" ] || fail "${3:-values differ}: expected '$2', got '$1'"
}

assert_contains() {
    [[ $1 == *"$2"* ]] || fail "${3:-missing text}: '$2' not found in:"$'\n'"$1"
}

assert_not_contains() {
    [[ $1 != *"$2"* ]] || fail "${3:-unexpected text}: '$2' found in:"$'\n'"$1"
}

# Runs the CLI, keeping stdout+stderr in OUT and the exit status in RC.
run() {
    OUT="$("$SPMB" "$@" 2>&1)"
    RC=$?
}

val() {
    sed -n "s/^$2=//p" "$1" | tail -n 1
}

# init + the settings a deploy needs.
ready() {
    local env=$1
    "$SPMB" init "$env" >/dev/null 2>&1 || fail "init $env failed"
    sed -i 's/^SPMB_PORT=.*/SPMB_PORT=8191/' "$SPMB_ROOT/$env/app.env"
}

deployed() {
    local env=$1 tag=$2
    run deploy "$env" "$tag"
    assert_eq "$RC" 0 "deploy $env $tag exit status ($OUT)"
}

healthy_ps() {
    FAKE_PS="$W/ps"
    export FAKE_PS
    local tag
    tag="$(val "$SPMB_ROOT/$1/app.env" SPMB_TAG)"
    {
        for s in web horizon scheduler ssr gotenberg postgres valkey valkey-cache; do
            echo "$s|running|healthy|ghcr.io/arumiforge/spmb:$tag"
        done
    } >"$FAKE_PS"
}

# ---------------------------------------------------------------------------------------------------------------
# Tests

test_help() {
    run help
    assert_eq "$RC" 0 "help exit status"
    for c in init deploy rollback demo backup restore check status logs artisan compose; do
        assert_contains "$OUT" "  $c " "help lists $c"
    done
    run
    assert_eq "$RC" 0 "no arguments"
    assert_contains "$OUT" "Usage: spmb"
    run frobnicate
    assert_eq "$RC" 2 "unknown command"
}

test_init_fills_secrets() {
    run init staging
    assert_eq "$RC" 0 "init exit status ($OUT)"
    local file="$SPMB_ROOT/staging/app.env"
    assert_eq "$(stat -c %a "$file")" 600 "app.env mode"
    assert_eq "$(stat -c %a "$SPMB_ROOT/staging")" 700 "env dir mode"
    assert_not_contains "$(cat "$file")" CHANGE_ME
    [[ $(val "$file" APP_KEY) =~ ^base64:[A-Za-z0-9+/]{43}=$ ]] || fail "APP_KEY format"
    for k in DB_PASSWORD DB_ROOT_PASSWORD REDIS_PASSWORD; do
        [[ $(val "$file" "$k") =~ ^[0-9a-f]{64}$ ]] || fail "$k is not 64 hex"
        assert_not_contains "$OUT" "$(val "$file" "$k")" "secret $k printed"
    done
    assert_not_contains "$OUT" "$(val "$file" APP_KEY)" "APP_KEY printed"
    assert_eq "$(val "$file" SPMB_ENV)" staging
    assert_eq "$(val "$file" APP_ENV)" staging
    assert_eq "$(val "$file" MAIL_HOST)" "" "other values kept"
    assert_contains "$OUT" "NEXT: "
    assert_contains "$OUT" "SPMB_PORT"
}

test_init_is_idempotent() {
    "$SPMB" init production >/dev/null
    local file="$SPMB_ROOT/production/app.env" before
    sed -i 's/^SPMB_PORT=.*/SPMB_PORT=8190/' "$file"
    before="$(cat "$file")"
    run init production
    assert_eq "$RC" 0 "second init"
    assert_eq "$(cat "$file")" "$before" "app.env unchanged"
    assert_contains "$OUT" "keeping its values"
    assert_eq "$(grep -c '^SPMB_ENV=' "$file")" 1 "no duplicate keys"
}

test_rejects_bad_env_and_tag() {
    run init development
    assert_eq "$RC" 2 "bad env"
    assert_contains "$OUT" "unknown environment"
    run deploy staging nothex
    assert_eq "$RC" 2 "bad tag"
    run deploy staging ABCDEF123456
    assert_eq "$RC" 2 "upper case tag"
    run deploy staging 0123456789abc
    assert_eq "$RC" 2 "13 characters"
    run deploy staging
    assert_eq "$RC" 2 "missing tag"
    run check
    assert_eq "$RC" 2 "missing env"
    [ ! -e "$SPMB_ROOT/development" ] || fail "created a directory for a bad env"
}

test_deploy_refuses_incomplete_app_env() {
    "$SPMB" init staging >/dev/null
    run deploy staging "$TAG1"
    assert_eq "$RC" 1 "deploy without SPMB_PORT"
    assert_contains "$OUT" "SPMB_PORT"
    sed -i 's/^SPMB_PORT=.*/SPMB_PORT=8191/; s/^REDIS_PASSWORD=.*/REDIS_PASSWORD=CHANGE_ME/' "$SPMB_ROOT/staging/app.env"
    run deploy staging "$TAG1"
    assert_eq "$RC" 1 "deploy with CHANGE_ME"
    assert_contains "$OUT" "REDIS_PASSWORD"
    run deploy staging 0000000000ff
    assert_eq "$RC" 1 "unknown commit"
}

test_deploy_happy_path() {
    ready staging
    sed -i 's/^SPMB_OPS_INGEST=.*/SPMB_OPS_INGEST=1/' "$SPMB_ROOT/staging/app.env"
    deployed staging "$TAG1"
    local d="$SPMB_ROOT/staging" log
    assert_contains "$OUT" "OK: spmb-staging runs $TAG1"
    [ -f "$d/releases/$TAG1/deploy/compose.yaml" ] || fail "release not extracted"
    [ -f "$d/releases/$TAG1/stack.env" ] || fail "stack.env not extracted"
    [ ! -e "$d/releases/$TAG1/README.md" ] || fail "release holds more than deploy/ and stack.env"
    [ -L "$d/current" ] || fail "current is not a symlink"
    assert_eq "$(readlink "$d/current")" "releases/$TAG1" "current target"
    assert_eq "$(val "$d/app.env" SPMB_TAG)" "$TAG1" "SPMB_TAG"
    assert_eq "$(stat -c %a "$d/app.env")" 600 "app.env mode after deploy"
    [ ! -e "$d/previous-tag" ] || fail "previous-tag on first deploy"
    log="$(cat "$FAKE_LOG")"
    assert_contains "$log" "compose -p spmb-staging --project-directory $d -f $d/releases/$TAG1/deploy/compose.yaml -f $d/releases/$TAG1/deploy/compose.ops.yaml --env-file $d/releases/$TAG1/stack.env --env-file $d/app.env"
    assert_contains "$log" "SPMB_TAG=$TAG1 compose"
    assert_contains "$log" "pull --quiet web ssr"
    assert_contains "$log" "up -d --wait postgres valkey valkey-cache"
    assert_contains "$log" "run --rm migrate"
    assert_contains "$log" "up -d --wait --wait-timeout 300 --remove-orphans"
    assert_contains "$log" "curl http://127.0.0.1:8191/up"
    assert_not_contains "$log" "image prune" "never a global prune"
    assert_not_contains "$log" "pg_dump" "no backup on staging"

    : >"$FAKE_LOG"
    export FAKE_IMAGE_TAGS="$TAG1 ssr-$TAG1 0123456789ab ssr-0123456789ab latest"
    deployed staging "$TAG2"
    assert_eq "$(readlink "$d/current")" "releases/$TAG2" "current after second deploy"
    assert_eq "$(cat "$d/previous-tag")" "$TAG1" "previous-tag"
    assert_eq "$(val "$d/app.env" SPMB_TAG)" "$TAG2"
    log="$(cat "$FAKE_LOG")"
    assert_contains "$log" "image rm ghcr.io/arumiforge/spmb:0123456789ab"
    assert_contains "$log" "image rm ghcr.io/arumiforge/spmb:ssr-0123456789ab"
    assert_not_contains "$log" "image rm ghcr.io/arumiforge/spmb:$TAG1" "kept release image removed"
    assert_not_contains "$log" "image rm ghcr.io/arumiforge/spmb:latest"
}

test_deploy_without_ops_file() {
    ready staging
    deployed staging "$TAG1"
    assert_not_contains "$(cat "$FAKE_LOG")" "compose.ops.yaml"
}

test_deploy_keeps_three_releases() {
    ready staging
    deployed staging "$TAG1"
    sleep 0.01
    deployed staging "$TAG2"
    sleep 0.01
    deployed staging "$TAG3"
    sleep 0.01
    deployed staging "$TAG4"
    local n
    n="$(find "$SPMB_ROOT/staging/releases" -mindepth 1 -maxdepth 1 | wc -l)"
    assert_eq "$n" 3 "number of releases"
    [ ! -e "$SPMB_ROOT/staging/releases/$TAG1" ] || fail "oldest release kept"
    [ -d "$SPMB_ROOT/staging/releases/$TAG3" ] || fail "previous release removed"
}

test_deploy_failure_brings_previous_back() {
    ready staging
    deployed staging "$TAG1"
    : >"$FAKE_LOG"
    FAKE_UP_FAIL_TAG="$TAG2" run deploy staging "$TAG2"
    local d="$SPMB_ROOT/staging" log
    assert_eq "$RC" 1 "failed deploy exit status"
    assert_contains "$OUT" "bringing $TAG1 back"
    assert_eq "$(readlink "$d/current")" "releases/$TAG1" "current unchanged"
    assert_eq "$(val "$d/app.env" SPMB_TAG)" "$TAG1" "SPMB_TAG unchanged"
    [ ! -e "$d/previous-tag" ] || fail "previous-tag written on failure"
    log="$(cat "$FAKE_LOG")"
    assert_contains "$log" "SPMB_TAG=$TAG1 compose -p spmb-staging --project-directory $d -f $d/current/deploy/compose.yaml --env-file $d/current/stack.env --env-file $d/app.env up -d --wait"
}

test_deploy_failed_probe_brings_previous_back() {
    ready staging
    deployed staging "$TAG1"
    FAKE_UP_RC=22 run deploy staging "$TAG2"
    assert_eq "$RC" 1 "deploy with a dead /up"
    assert_contains "$OUT" "/up does not answer"
    assert_contains "$OUT" "bringing $TAG1 back"
    assert_eq "$(readlink "$SPMB_ROOT/staging/current")" "releases/$TAG1"
}

test_deploy_failed_migration_changes_nothing() {
    ready staging
    deployed staging "$TAG1"
    : >"$FAKE_LOG"
    FAKE_MIGRATE_RC=1 run deploy staging "$TAG2"
    assert_eq "$RC" 1 "failed migration"
    assert_contains "$OUT" "migrations failed"
    assert_not_contains "$(cat "$FAKE_LOG")" "--wait-timeout" "app services restarted after a failed migration"
    assert_eq "$(readlink "$SPMB_ROOT/staging/current")" "releases/$TAG1"
}

test_rollback() {
    ready staging
    run rollback staging
    assert_eq "$RC" 1 "rollback without previous tag"
    deployed staging "$TAG1"
    deployed staging "$TAG2"
    : >"$FAKE_LOG"
    run rollback staging
    assert_eq "$RC" 0 "rollback exit status ($OUT)"
    assert_eq "$(readlink "$SPMB_ROOT/staging/current")" "releases/$TAG1"
    assert_eq "$(val "$SPMB_ROOT/staging/app.env" SPMB_TAG)" "$TAG1"
    assert_eq "$(cat "$SPMB_ROOT/staging/previous-tag")" "$TAG2"
    assert_not_contains "$(cat "$FAKE_LOG")" "run --rm migrate" "rollback migrated"
}

test_production_deploy_backs_up_first() {
    ready production
    deployed production "$TAG1"
    assert_not_contains "$(cat "$FAKE_LOG")" "pg_dump" "backup on the first deploy"
    deployed production "$TAG2"
    local run
    run="$(find "$SPMB_ROOT/production/backups" -mindepth 1 -maxdepth 1 -name '*-pre-deploy' | head -n 1)"
    [ -n "$run" ] || fail "no pre-deploy backup"
    [ -f "$run/manifest" ] || fail "backup incomplete"
    assert_contains "$(cat "$run/manifest")" "tag=$TAG1"
    : >"$FAKE_LOG"
    run rollback production
    assert_eq "$RC" 0 "production rollback"
    assert_not_contains "$(cat "$FAKE_LOG")" "pg_dump" "backup on rollback"
}

test_backup_layout() {
    ready staging
    deployed staging "$TAG1"
    run backup staging
    assert_eq "$RC" 0 "backup exit status ($OUT)"
    local b="$SPMB_ROOT/staging/backups" run log
    assert_eq "$(stat -c %a "$b")" 700 "backups mode"
    run="$(find "$b" -mindepth 1 -maxdepth 1 -type d -name '*-daily')"
    [ -n "$run" ] || fail "no daily run"
    for f in globals.sql db-spmb_central.dump db-spmb_reference.dump db-spmb_s_demo_satu.dump storage.tar.gz app.env manifest; do
        [ -f "$run/$f" ] || fail "missing $f"
        assert_eq "$(stat -c %a "$run/$f")" 600 "mode of $f"
    done
    log="$(cat "$FAKE_LOG")"
    assert_contains "$log" "exec -T postgres pg_dumpall -U postgres --globals-only"
    assert_contains "$log" "pg_dump -U postgres -d spmb_central -Fc"
    assert_contains "$log" "run --rm --network none -v spmb-staging_storage:/s:ro"
    assert_contains "$log" "postgres:18"
    run backup staging weekly
    assert_eq "$RC" 2 "bad kind"
}

test_restore_needs_yes() {
    ready staging
    deployed staging "$TAG1"
    "$SPMB" backup staging >/dev/null 2>&1 || fail "backup failed"
    local name stamp
    name="$(find "$SPMB_ROOT/staging/backups" -mindepth 1 -maxdepth 1 -type d -name '*-daily' -printf '%f\n')"
    stamp="${name%-daily}"
    : >"$FAKE_LOG"
    run restore staging "$stamp"
    assert_eq "$RC" 1 "restore without --yes"
    assert_contains "$OUT" "Nothing changed"
    assert_contains "$OUT" "drop and restore database spmb_central"
    assert_contains "$OUT" "app.env is NOT restored"
    assert_eq "$(grep -c compose "$FAKE_LOG")" 0 "docker called without --yes"
    run restore staging 20990101-000000
    assert_eq "$RC" 1 "unknown stamp"
    run restore staging '../x'
    assert_eq "$RC" 2 "bad stamp"

    healthy_ps staging
    run restore staging "$stamp" --yes
    assert_eq "$RC" 0 "restore --yes exit status ($OUT)"
    local log
    log="$(cat "$FAKE_LOG")"
    assert_contains "$log" "stop web horizon scheduler"
    assert_contains "$log" "DROP DATABASE \"spmb_central\" WITH (FORCE)"
    assert_contains "$log" "pg_restore -U postgres --create --exit-on-error -d postgres"
    assert_contains "$log" "-v spmb-staging_storage:/s -v"
    assert_contains "$OUT" "[ok] service web"
}

test_demo() {
    ready production
    run demo production
    assert_eq "$RC" 1 "demo on production"
    assert_contains "$OUT" "staging only"

    ready staging
    deployed staging "$TAG1"
    run demo staging
    assert_eq "$RC" 1 "demo without SPMB_DEMO_SCHOOLS"
    sed -i 's/^SPMB_DEMO_SCHOOLS=.*/SPMB_DEMO_SCHOOLS=demo-satu|Sekolah Demo Satu|satu.example.test; demo-dua|Sekolah Demo Dua|dua.example.test/' \
        "$SPMB_ROOT/staging/app.env"
    : >"$FAKE_LOG"
    FAKE_EXISTING_SLUGS=demo-satu run demo staging
    assert_eq "$RC" 0 "demo exit status ($OUT)"
    assert_contains "$OUT" "demo-satu exists; skipped"
    local log
    log="$(cat "$FAKE_LOG")"
    assert_contains "$log" "exec -T web php artisan spmb:school:create demo-dua Sekolah Demo Dua --domain=dua.example.test --preset=demo"
    assert_not_contains "$log" "spmb:school:create demo-satu"
    sed -i 's/^SPMB_DEMO_SCHOOLS=.*/SPMB_DEMO_SCHOOLS=Bad Slug|X|x.example.test/' "$SPMB_ROOT/staging/app.env"
    run demo staging
    assert_eq "$RC" 1 "invalid slug"
}

test_check_healthy() {
    ready staging
    deployed staging "$TAG1"
    healthy_ps staging
    echo "8191 spmb-staging staging.example.test" >"$SPMB_PORTS_FILE"
    run check staging
    assert_eq "$RC" 0 "check exit status ($OUT)"
    assert_contains "$OUT" "[ok] app.env exists, mode 600"
    assert_contains "$OUT" "[ok] release $TAG1 matches SPMB_TAG"
    assert_contains "$OUT" "[ok] service valkey-cache: running, healthy"
    assert_contains "$OUT" "[ok] /up answers on 127.0.0.1:8191"
    assert_contains "$OUT" "[ok] health central: ok"
    assert_contains "$OUT" "[--] health ssr: skipped"
    assert_contains "$OUT" "[ok] port 8191 is listed"
    assert_contains "$OUT" "[--] no backup yet"
    assert_contains "$OUT" "[ok] image ghcr.io/arumiforge/spmb:$TAG1"
    assert_not_contains "$OUT" "[!!]"
    SPMB_USE_JQ=0 run check staging
    assert_eq "$RC" 0 "check without jq"
    assert_contains "$OUT" "[ok] health valkey_cache: ok"
    assert_contains "$OUT" "[--] health ssr: skipped"
}

test_check_unhealthy() {
    ready production
    deployed production "$TAG1"
    healthy_ps production
    sed -i 's/^horizon|running|healthy/horizon|running|unhealthy/; /^gotenberg|/d' "$FAKE_PS"
    chmod 640 "$SPMB_ROOT/production/app.env"
    echo "8190 other-app other.example.test" >"$SPMB_PORTS_FILE"
    FAKE_UP_RC=22 FAKE_KESEHATAN='{"status":"fail","checks":{"central":"fail","valkey":"ok"}}' run check production
    assert_eq "$RC" 1 "check exit status"
    assert_contains "$OUT" "[!!] app.env has mode 640"
    assert_contains "$OUT" "[!!] service horizon: unhealthy"
    assert_contains "$OUT" "[!!] service gotenberg: not created"
    assert_contains "$OUT" "[!!] /up does not answer"
    assert_contains "$OUT" "[!!] health central: fail"
    assert_contains "$OUT" "[ok] health valkey: ok"
    assert_contains "$OUT" "[!!] port 8191 is not listed"
    assert_contains "$OUT" "[!!] no backup yet"
    assert_contains "$OUT" "NEXT: sudo spmb backup production"
    FAKE_KESEHATAN='' run check production
    assert_contains "$OUT" "[!!] /kesehatan does not answer"
    rm -f "$SPMB_PORTS_FILE"
    run check production
    assert_contains "$OUT" "[--] $SPMB_PORTS_FILE not found"
}

test_check_without_app_env() {
    mkdir -p "$SPMB_ROOT/staging"
    run check staging
    assert_eq "$RC" 1 "check without app.env"
    assert_contains "$OUT" "NEXT: sudo spmb init staging"
}

test_check_app() {
    OUT="$("$CHECK_APP" 2>&1)"
    RC=$?
    assert_eq "$RC" 0 "check-app with no environment"
    assert_contains "$OUT" "[--] no SPMB environment"
    ready staging
    deployed staging "$TAG1"
    healthy_ps staging
    echo "8191 spmb-staging staging.example.test" >"$SPMB_PORTS_FILE"
    OUT="$("$CHECK_APP" 2>&1)"
    RC=$?
    assert_eq "$RC" 0 "check-app staging healthy ($OUT)"
    assert_contains "$OUT" "spmb-staging:"
    assert_contains "$OUT" "  [ok] /up answers"
    mkdir -p "$SPMB_ROOT/production"
    OUT="$("$CHECK_APP" 2>&1)"
    RC=$?
    assert_eq "$RC" 1 "check-app with a broken production"
    assert_contains "$OUT" "spmb-production:"
    assert_contains "$OUT" $'\nNEXT: sudo spmb init production'
}

test_init_production_values() {
    run init production
    assert_eq "$RC" 0 "init production"
    local file="$SPMB_ROOT/production/app.env"
    assert_eq "$(val "$file" SENTRY_ENVIRONMENT)" production
    assert_eq "$(val "$file" SPMB_DEMO_SCHOOLS)" "" "no demo schools in production"
    "$SPMB" init staging >/dev/null
    assert_eq "$(val "$SPMB_ROOT/staging/app.env" SENTRY_ENVIRONMENT)" staging
}

test_init_adds_new_template_keys() {
    "$SPMB" init staging >/dev/null
    local file="$SPMB_ROOT/staging/app.env"
    sed -i '/^MAIL_HOST=/d; /^REDIS_PASSWORD=/d' "$file"
    run init staging
    assert_eq "$RC" 0 "init with missing keys"
    assert_contains "$OUT" "added new template keys: "
    assert_eq "$(grep -c '^MAIL_HOST=' "$file")" 1 "MAIL_HOST back once"
    [[ $(val "$file" REDIS_PASSWORD) =~ ^[0-9a-f]{64}$ ]] || fail "new secret key generated"
    assert_not_contains "$(cat "$file")" CHANGE_ME
}

test_passthrough_commands() {
    ready staging
    run status staging
    assert_eq "$RC" 1 "status before a deploy"
    deployed staging "$TAG1"
    : >"$FAKE_LOG"
    run artisan staging about --only=environment
    assert_eq "$RC" 0 "artisan"
    run logs staging web --since 10m
    run compose staging ps
    run status staging
    assert_contains "$OUT" "tag $TAG1"
    local log
    log="$(cat "$FAKE_LOG")"
    assert_contains "$log" "exec -T web php artisan about --only=environment"
    assert_contains "$log" "logs --tail 200 web --since 10m"
    : >"$FAKE_LOG"
    run logs staging web --tail 50
    assert_contains "$(cat "$FAKE_LOG")" "logs web --tail 50"
    assert_not_contains "$(cat "$FAKE_LOG")" "--tail 200"
    assert_contains "$log" "--env-file $SPMB_ROOT/staging/app.env ps"
    run artisan staging
    assert_eq "$RC" 2 "artisan without arguments"
    : >"$FAKE_LOG"
    run reference staging --force
    assert_eq "$RC" 0 "reference"
    assert_contains "$(cat "$FAKE_LOG")" "run --rm -T migrate php -d memory_limit=512M artisan referensi:import --no-interaction --force"
}

test_lock_blocks_second_deploy() {
    ready staging
    exec 7>"$SPMB_ROOT/staging/.deploy.lock"
    flock -n 7 || fail "could not take the lock"
    run deploy staging "$TAG1"
    assert_eq "$RC" 1 "deploy while locked"
    assert_contains "$OUT" "another deploy"
}

# ---------------------------------------------------------------------------------------------------------------

for t in $(declare -F | awk '{print $3}' | grep '^test_'); do
    [ -z "$FILTER" ] || [[ $t == *"$FILTER"* ]] || continue
    if (setup && "$t"); then
        echo "ok   $t"
        PASSED=$((PASSED + 1))
    else
        echo "FAIL $t"
        FAILED=$((FAILED + 1))
        FAILED_NAMES+=("$t")
    fi
done

echo
echo "$PASSED passed, $FAILED failed"
[ "$FAILED" -eq 0 ] || {
    printf '  %s\n' "${FAILED_NAMES[@]}"
    exit 1
}
