# Parallel work: coordinator, sub-agents, merges

How one Claude Code session builds several tasks at once with sub-agents (D-114), and how separate
sessions cooperate. The repository is the only shared memory (`.claude/skills/spmb-session`).

## Roles

| Role | Who | May touch |
| --- | --- | --- |
| Coordinator | The session the user talks to | The batch branch, shared files (below), merges, pushes, the PR |
| Sub-agent | Agent-tool worker in its own worktree | Only the files listed in its task; commits locally, never pushes |
| Arumi Studios | The user | Answers questions, merges the batch PR into `main` |

**Shared files** (coordinator only): `docs/progress.md`, `CHANGELOG.md`, `docs/decisions.md` (and the
next D-number), `docs/requirements.md`, `docs/roadmap.md`, `docs/rewrite-plan.md`, `docs/README.md`,
`ai/README.md`, `composer.json`/`composer.lock`, `package.json`/`pnpm-lock.yaml`, the permission registry
(`PermissionRegistry` and its test), `resources/icons.json`, `stack.env`, `.github/`, `.claude/`. The coordinator
also hands out migration timestamps (each agent gets its own hour inside the stage's `2027_01_<nn>_…` range).
A sub-agent that needs a change in one of these says so in its report instead.

## Procedure

1. **Plan the batch.** Start with `spmb-session`. The batch branch is the session's own branch (cloud
   sessions may push only there). Split the work into tasks whose file lists do not overlap; anything
   every task needs (migrations for shared tables, permissions, menu entries, language keys, settings
   defaults) is done by the coordinator first and committed before the wave starts.
2. **Waves of at most 3 sub-agents** (4 vCPU). For each task:
   `scripts/agent-worktree.sh a1 <batch-branch>-a1` → `../spmb-a1` with dependencies, built assets and its
   own test databases (`TEST_DB_PREFIX=spmb_test_a1`: workers use `spmb_test_a1_<n>`, school databases
   `spmb_test_a1_<n>_s_<slug>`, plus `spmb_test_a1_reference` and `spmb_test_a1_template`). Start the agents in the background with
   the template below; tasks that touch the same file go to a later wave.
3. **Sub-agent work.** Only its files; `composer test:affected -- <batch-branch>` and `composer lint`;
   `pnpm run build` only when it changed frontend files (and then checks pages at 360 and 1280 px); commits
   as Arumi Studios with Conventional Commits; never pushes, never edits shared files.
   Its final report: branch, commits, test result, files changed, and proposed changelog lines, decisions,
   progress notes or shared-file changes.
4. **Merge rule** (no "must be up to date"): when an agent reports, the coordinator reads the diff and
   `git merge --no-ff <agent-branch>` into the batch branch. It merges when the agent's tests passed and the
   merge has no conflict; on a conflict the agent (or the coordinator) fixes it on the agent branch first.
   Then `git worktree remove ../spmb-a1 && git branch -d <agent-branch>` (its `spmb_test_a1*` databases
   can stay; the next run with that label empties them).
5. **End of wave.** The coordinator applies the reported shared-file changes in one commit, runs
   `composer test` (full suite, all cores), `composer lint`, `pnpm run build`, pushes, and starts
   `scripts/ci-wait.sh` as one background command. Next wave starts right away; if CI turns red, fix
   forward with a small commit on the batch branch (never revert other agents' work silently).
6. **Batch PR.** One PR from the batch branch into `main` (template in `.github/`), opened after the first
   push and updated per wave. Arumi Studios merges it; no session merges into `main`.

Separate cloud sessions (several accounts) follow the same rules: one coordinator session owns the
batch branch and the shared files; worker sessions push their own branch and open a PR into the batch
branch, which the coordinator merges under the same merge rule.

## Rewrite rules (D-173)

- **Commands** (`docs/development.md`): `composer test` (Pest in parallel on PostgreSQL template databases, all
  cores), `composer test:affected -- [base] [-- <pest args>]` (tests of the changed files), `composer test:isolation`,
  `composer lint` (Pint, Larastan max, Rector dry run), `composer fix`, `pnpm run build`. JavaScript packages with
  pnpm only. Sub-agent worktrees get their own test databases (`spmb_test_<label>_<n>`, see step 2).
- **Workflow mode**: when a stage needs more fan-out than waves of three, the coordinator may switch to a workflow
  coordinator mode (a multi-agent workflow) instead of single sub-agents. The rules stay: one coordinator, disjoint
  file lists, shared files only by the coordinator, the merge rule, full suite and CI per wave.
- **Context limit** (D-200): the coordinator session stays under **200K tokens** (auto-compact at 200K; at about 160K with
  more than a small step left: commit, push, hand off); every sub-agent or workflow agent stays under **150K** (at about
  120K with work left it commits and reports). Sub-agents use the `worker` agent (coordinator's model, high effort).
  Size tasks to fit: split by sub-module or page group (e.g. public vs staff pages of one module), give each task
  only the files and decisions it needs, and have agents report briefly. A job that runs out of room stops at a clean
  point and reports what is left.
- **Parallel coordinator sessions**: `docs/next-session.md` may hand out two or three stages at once (the "Parallel
  with" column of the stage table). Each session gets reserved D-numbers, a migration timestamp range
  (`2027_01_<stage>_HHMMSS`) and a disjoint file list; only one of them may edit permissions and shared config (named
  in the prompt); each merges `origin/main` before its last push and resolves conflicts in shared docs by keeping
  both sides' lines. Each opens its own PR into `main`.

## Coordinator prompt template

Paste into the coordinator session, filled in:

```text
You are the coordinator for <batch goal>. Follow docs/coordination.md and CLAUDE.md.
Batch branch: <session branch>. Waves of at most 3 sub-agents.
Shared work first (you, before wave 1): <migrations/permissions/menu/language keys/settings>.
Wave 1:
  a1 <task> — files: <paths or globs>; migration timestamp: <YYYY-MM-DD-HHMM00>; done when: <criteria>
  a2 <task> — files: <…>; done when: <…>
  a3 <task> — files: <…>; done when: <…>
Wave 2 (after wave 1 is merged): <…>
For each agent: scripts/agent-worktree.sh <label> <batch>-<label>, then start it in the background
with the sub-agent template. Merge each agent when its tests pass and the merge is clean; at the end
of a wave apply shared-file changes, run composer test + lint + pnpm run build, push, run
scripts/ci-wait.sh in the background, fix forward if CI is red. Update docs/progress.md last.
```

## Sub-agent prompt template

```text
You are sub-agent <label> for SPMB. Work only in <worktree path> on branch <agent branch>
(cd there in every command). Read CLAUDE.md and the skills it names for this kind of work.
Task: <task>. You may create or change ONLY: <file list>. Migration timestamp: <…> (if any).
Do not edit docs/progress.md, CHANGELOG.md, docs/decisions.md or any other shared file; do not
add dependencies; do not push.
Check: composer test:affected -- <batch branch>, composer lint
(pnpm run build + screenshots at 360/1280 px only if you changed frontend files).
Commit as Arumi Studios, Conventional Commits, no AI attribution.
Report: commits, test result, files changed, and proposed CHANGELOG lines / decisions / progress
notes / shared-file changes for the coordinator.
```

## Checks

- Every route has a permission test (allowed role, denied role, guest); breadcrumbs on admin pages;
  responsive 360 → 1920 px; UI text per `spmb-copy`; personal data rules per `spmb-module`.
- Tests must not depend on order: every test starts from the template database and fresh services
  (`docs/rewrite-plan.md` §9).
