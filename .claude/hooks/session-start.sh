#!/bin/bash
# Commit as Arumi Studios in every session, with the repository's commit-msg hook (CLAUDE.md, D-200).
cd "${CLAUDE_PROJECT_DIR:-$(dirname "$0")/../..}" || exit 0
git config --local user.name "Arumi Studios"
git config --local user.email "arumiforge@gmail.com"
git config --local core.hooksPath .githooks
git config --local commit.gpgsign false
exit 0
