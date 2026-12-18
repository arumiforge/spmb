#!/usr/bin/env bash
# Stack test: the real server stack (deploy/compose.yaml) with given images, operated by the server CLI exactly as on
# staging, in a throwaway SPMB_ROOT. Used by CI (image job) and locally after building the images (D-218):
#
#   tests/deploy/stack.sh <app-image> <ssr-image>       e.g. tests/deploy/stack.sh spmb:ci spmb-ssr:ci
#
# Steps: tag the images as ghcr.io/arumiforge/spmb:<sha12> and :ssr-<sha12> (sha12 = HEAD of SPMB_SRC), `spmb init
# staging`, fill the non-secret settings, `spmb deploy` (migrations), `spmb demo` (two demo schools), `spmb reference`
# (the full reference import), `spmb check` (must be green), then a school's home page through web + SSR. Leaves the stack running; tear it down with
# `deploy/server/spmb compose staging down -v`.
set -euo pipefail

app_image="${1:?usage: stack.sh <app-image> <ssr-image>}"
ssr_image="${2:?usage: stack.sh <app-image> <ssr-image>}"

repo="$(cd "$(dirname "$0")/../.." && pwd)"
export SPMB_SRC="${SPMB_SRC:-$repo}"
export SPMB_ROOT="${SPMB_ROOT:-$(mktemp -d)/spmb}"
export SPMB_PORTS_FILE="${SPMB_PORTS_FILE:-$SPMB_ROOT/PORTS}"
export SPMB_FETCH=0 SPMB_PULL=0
port="${STACK_PORT:-8199}"
cli="$repo/deploy/server/spmb"

tag="$(git -C "$SPMB_SRC" rev-parse HEAD | cut -c1-12)"
docker tag "$app_image" "ghcr.io/arumiforge/spmb:$tag"
docker tag "$ssr_image" "ghcr.io/arumiforge/spmb:ssr-$tag"

mkdir -p "$SPMB_ROOT"
echo "$port spmb-staging staging.example.test" > "$SPMB_PORTS_FILE"

echo "::group::spmb init staging"
"$cli" init staging
echo "::endgroup::"

env_file="$SPMB_ROOT/staging/app.env"
set_kv() { # set_kv KEY VALUE: replace or append one line (values here contain no '|' for sed except demo list)
    local key="$1" value="$2" tmp
    tmp="$(mktemp)"
    grep -v "^${key}=" "$env_file" > "$tmp" || true
    printf '%s=%s\n' "$key" "$value" >> "$tmp"
    cat "$tmp" > "$env_file"
    rm -f "$tmp"
}
set_kv SPMB_PORT "$port"
set_kv APP_URL "https://staging.example.test"
set_kv CENTRAL_DOMAINS "staging.example.test,localhost,127.0.0.1"
set_kv SPMB_DEMO_SCHOOLS "demo-satu|Sekolah Demo Satu|satu.example.test;demo-dua|Sekolah Demo Dua|dua.example.test"
set_kv MAIL_MAILER log
set_kv OCTANE_WORKERS 2
if grep -q '=CHANGE_ME' "$env_file"; then
    echo "app.env still has CHANGE_ME values after init:" >&2
    grep '=CHANGE_ME' "$env_file" | cut -d= -f1 >&2
    exit 1
fi

echo "::group::spmb deploy staging $tag"
"$cli" deploy staging "$tag"
echo "::endgroup::"

echo "::group::spmb demo staging"
"$cli" demo staging
"$cli" demo staging # idempotent: the second run creates nothing
echo "::endgroup::"

echo "::group::spmb reference staging"
"$cli" reference staging # the full reference import within the migrate container's memory limit
echo "::endgroup::"

echo "::group::spmb check staging"
"$cli" check staging
echo "::endgroup::"

# A school's public home page: tenant routing by host, the school database, Inertia SSR through the ssr container.
for host in satu.example.test dua.example.test; do
    body="$(curl -fsS -m 20 -H "Host: $host" "http://127.0.0.1:$port/")"
    if ! grep -q 'id="app"' <<< "$body"; then
        echo "$host: the home page has no Inertia root element" >&2
        exit 1
    fi
    if grep -Eq '<div id="app"[^>]*>[[:space:]]*</div>' <<< "$body"; then
        echo "$host: the home page was not server-side rendered (empty #app)" >&2
        exit 1
    fi
    echo "[ok] $host: home page rendered by web + ssr"
done

# /kesehatan is internal: through Cloudflare (CF-Ray header) it must not exist.
code="$(curl -s -o /dev/null -w '%{http_code}' -H 'CF-Ray: test' "http://127.0.0.1:$port/kesehatan")"
[ "$code" = 404 ] || { echo "/kesehatan answered $code with a CF-Ray header (want 404)" >&2; exit 1; }
echo "[ok] /kesehatan is hidden from requests through Cloudflare"

echo "Stack test passed: spmb-staging runs $tag"
