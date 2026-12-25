#!/usr/bin/env bash
# Waits until every GitHub check on a pushed commit has finished (D-114).
#
#   scripts/ci-wait.sh [ref]        default ref: HEAD (push it first)
#
# Run it once per push as a background command (Claude Code: Bash with run_in_background), so
# the session is told when CI is done instead of polling. Prints one line per check, then exits
# 0 when all passed, 1 when one failed (with its link), 2 on timeout (CI_WAIT_TIMEOUT, 1800 s).
#
# The checks of a queued workflow do not exist yet, so the checks alone can look finished while CI has not started.
# The result therefore comes from the workflow runs: each workflow in CI_WAIT_WORKFLOWS must have a finished run.
set -euo pipefail

sha=$(git rev-parse --verify "${1:-HEAD}^{commit}")
repo=${GH_REPO:-$(git remote get-url origin | sed -E 's#\.git$##; s#.*[:/]([^/]+/[^/]+)$#\1#')}
interval=${CI_WAIT_INTERVAL:-30}
timeout=${CI_WAIT_TIMEOUT:-1800}
workflows=${CI_WAIT_WORKFLOWS:-ci.yml commit-policy.yml}
start=$(date +%s)

# The newest run of each workflow, and the checks that belong to those runs or come from another app than Actions.
# shellcheck disable=SC2016
summary='
  .[0] as $runs | .[1] as $checks
  | ($runs.workflow_runs | map(select(.event == "pull_request" or .event == "push"))
    | group_by([.path, .event]) | map(max_by(.run_number))) as $latest
  | ($latest | map(.check_suite_id)) as $suites
  | ($checks.check_runs | map(select(.app.slug != "github-actions" or (.check_suite.id | IN($suites[]))))) as $own
  | ($latest | map(.path | split("/") | last)) as $found
  | {
      missing: (($workflows | split(" ") | map(select(. != ""))) - $found),
      running: [($latest[], $own[]) | select(.status != "completed") | .name],
      lines: [$own[] | "\(.conclusion)\t\(.name)"] | sort,
      failed: [($latest[], $own[]) | select(.conclusion | IN("success", "skipped", "neutral") | not)
        | "  \(.name) (\(.conclusion)): \(.html_url)"]
    }'

echo "Waiting for CI on ${sha:0:7} (${repo})…"
waiting='GitHub gave no answer'
while :; do
  # Only a complete answer counts: after a failed request the next round tries again.
  if runs=$(gh api "repos/${repo}/actions/runs?head_sha=${sha}&per_page=100" 2>/dev/null) &&
    checks=$(gh api "repos/${repo}/commits/${sha}/check-runs?per_page=100" 2>/dev/null) &&
    state=$(jq -s --arg workflows "$workflows" "$summary" <<<"${runs}${checks}" 2>/dev/null); then
    waiting=$(jq -r '[(.missing[] | "\(.) (not started)"), .running[]] | unique | join(", ")' <<<"$state")

    if [ -z "$waiting" ]; then
      jq -r '.lines[]' <<<"$state"
      if [ "$(jq '.failed | length' <<<"$state")" -eq 0 ]; then
        echo "CI green for ${sha:0:7} after $(($(date +%s) - start))s"
        exit 0
      fi
      echo "CI FAILED for ${sha:0:7}:"
      jq -r '.failed[]' <<<"$state"
      exit 1
    fi
  fi

  if [ $(($(date +%s) - start)) -ge "$timeout" ]; then
    echo "Timed out after ${timeout}s on ${sha:0:7}, still waiting for: ${waiting}"
    if [[ $waiting == *'(not started)'* ]]; then
      echo "A workflow does not start when the commit has no open pull request or the pull request has a conflict."
    fi
    exit 2
  fi
  sleep "$interval"
done
