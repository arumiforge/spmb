# Next session

Paste the block below as the first message of a new session. Each session does one stage and replaces this
file with the prompt for the next stage before it ends (D-138).

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: overhaul 0 — write the overhaul plan (no application code yet).

Base: `main` once PR #63 is merged; if it is still open, start from branch `pw/festive-euler-0xqrc5`
(it holds D-115…D-138, the interview rounds and `pro/`). Work on the branch this session was given.

Read first: `docs/decisions.md` D-115…D-138, `docs/interview/round-02.md` and `round-03.md` (proposed
defaults and the four open items), `docs/project-brief.md` Source 3, `docs/architecture.md`,
`docs/coordination.md`, the school's ERD and data dictionary summarised in round 2 and Source 3, and a
quick look at `pro/shadcnstudio/` (Radix variants: `ss-blocks/src/registry/radix`, `ss-components/src/registry/radix`)
and `pro/hugeicons/`.

Write `docs/overhaul-plan.md` (English):
1. Target architecture: CI4 + in-house Inertia adapter, React 19 + TypeScript, Vite, Tailwind v4, shadcn/ui
   + shadcn studio blocks, Hugeicons from `pro/hugeicons` by a list, SSR for public pages, i18n (id/en/ar RTL).
2. New schema following the school's ERD (D-133): every table with columns, keys and which current table it
   replaces; data move plan (default: setup data exported and re-imported, applicants start empty).
3. Page inventory: every current public and admin page plus the new ones (classes, statements, uploads in
   the form, paper documents, scores, announcements, results, WhatsApp, re-registration, interview,
   payments, equipment, roles), each mapped to a shadcn studio block or shell.
4. Stages, each sized for ONE session (about 2–4 hours of agent work), in build order, each with scope,
   files, tests and definition of done; mark which stages can use sub-agents (D-114). The integration branch
   `react` stays separate from `main` until the switch; `main` stays deployable.
5. Isometric art (D-135): new `ai/style-guide.md` outline and the list of Codex briefs to rewrite.
6. Risks against the wave 1 deadline (D-134) and the fallback (open wave 1 on the current system).

Done when: the plan is committed and pushed, `docs/progress.md` updated, a PR is open, and this file is
replaced with the prompt for overhaul stage 1 (the first build stage in the plan). Then stop.
```
