#!/usr/bin/env bash
# Waits until every GitHub check on a pushed commit has finished (D-114).
#
#   scripts/ci-wait.sh [ref]        default ref: HEAD (push it first)
#
# Run it once per push as a background command (Claude Code: Bash with run_in_background), so
# the session is told when CI is done instead of polling. Prints one line per check, then exits
# 0 when all passed, 1 when one failed (with its link), 2 on timeout (CI_WAIT_TIMEOUT, 1800 s).
set -euo pipefail

sha=$(git rev-parse "${1:-HEAD}")
repo=${GH_REPO:-$(git remote get-url origin | sed -E 's#\.git$##; s#.*[:/]([^/]+/[^/]+)$#\1#')}
interval=${CI_WAIT_INTERVAL:-30}
timeout=${CI_WAIT_TIMEOUT:-1800}
start=$(date +%s)

echo "Waiting for CI on ${sha:0:7} (${repo})…"
while :; do
  json=$(gh api "repos/${repo}/commits/${sha}/check-runs?per_page=100" 2>/dev/null || echo '{}')
  total=$(jq '.total_count // 0' <<<"$json")
  pending=$(jq '[.check_runs[]? | select(.status != "completed")] | length' <<<"$json")

  if [ "$total" -gt 0 ] && [ "$pending" -eq 0 ]; then
    jq -r '.check_runs[] | "\(.conclusion)\t\(.name)"' <<<"$json" | sort
    failed=$(jq -r '.check_runs[] | select(.conclusion != "success" and .conclusion != "skipped" and .conclusion != "neutral") | "  \(.name): \(.html_url)"' <<<"$json")
    if [ -z "$failed" ]; then
      echo "CI green for ${sha:0:7} after $(( $(date +%s) - start ))s"
      exit 0
    fi
    echo "CI FAILED for ${sha:0:7}:"
    echo "$failed"
    exit 1
  fi

  if [ $(( $(date +%s) - start )) -ge "$timeout" ]; then
    echo "Timed out after ${timeout}s: ${pending} of ${total} checks still running on ${sha:0:7}"
    exit 2
  fi
  sleep "$interval"
done
