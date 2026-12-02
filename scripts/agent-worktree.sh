#!/usr/bin/env bash
# Creates a git worktree for one sub-agent, ready to run tests on its own databases (D-114).
#
#   scripts/agent-worktree.sh <label> <branch> [base]     run from the main checkout
#
#   label   short id, a-z and 0-9 (a1, a2, a3)
#   branch  the agent's local branch, created from base when it does not exist
#   base    default: the current branch (the batch branch)
#
# Result: ../spmb-<label> with hard-linked vendor/, node_modules/ and built assets (no download;
# not symlinks, or Composer's autoloader would load the main checkout's app/) and a .env whose
# test database is spmb_test_<label> (workers: spmb_test_<label>_1, _2, …).
# Remove when merged: git worktree remove ../spmb-<label> && git branch -d <branch>
set -euo pipefail

label=${1:?label}
branch=${2:?branch}
main=$(git rev-parse --show-toplevel)
base=${3:-$(git -C "$main" rev-parse --abbrev-ref HEAD)}
dir="$(dirname "$main")/spmb-${label}"

[[ "$label" =~ ^[a-z0-9]{1,12}$ ]] || { echo "label: use a-z and 0-9 only" >&2; exit 2; }
[ ! -e "$dir" ] || { echo "$dir already exists" >&2; exit 2; }

if git -C "$main" show-ref --verify --quiet "refs/heads/${branch}"; then
  git -C "$main" worktree add -q "$dir" "$branch"
else
  git -C "$main" worktree add -q -b "$branch" "$dir" "$base"
fi

for path in vendor node_modules; do
  [ ! -d "$main/$path" ] || cp -al "$main/$path" "$dir/$path"
done
# Ignored build output under public/ (CSS/JS bundles, minified SVGs) that views and tests read.
git -C "$main" ls-files --others --ignored --exclude-standard --directory public | while read -r path; do
  mkdir -p "$dir/$(dirname "${path%/}")"
  cp -al "$main/${path%/}" "$dir/${path%/}"
done

sed -E "s/^(database\.tests\.database[[:space:]]*=[[:space:]]*).*/\1spmb_test_${label}/" "$main/.env" > "$dir/.env"
grep -q "^database.tests.database" "$dir/.env" || echo "database.tests.database = spmb_test_${label}" >> "$dir/.env"

echo "$dir"
