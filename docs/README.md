# SPMB Documentation

School admission system (Sistem Penerimaan Murid Baru) by Arumi Studios, offered as a service to many schools from
one application. First school: **SMP NU Al Ma'ruf Kudus**. Rebuilt on a new stack (D-164…D-200, `rewrite-plan.md`).

Documentation is written in English. User-facing guides for each role are in Indonesian and live inside the app:
`/panduan` for applicants and parents, `/admin/panduan` for staff (D-097).

| Document | Purpose |
| --- | --- |
| [next-session.md](next-session.md) | **Start here.** The prompt for the next session's stage (D-138) |
| [progress.md](progress.md) | **Read first.** Current state, active branches, next steps, blockers |
| [rewrite-plan.md](rewrite-plan.md) | **The plan.** Architecture, tenancy, central app, settings catalogue, schema, modules, testing, servers, stage table |
| [decisions.md](decisions.md) | Decision log: the rewrite decisions and the earlier ones still in force |
| [roadmap.md](roadmap.md) | Stage blocks and status |
| [project-brief.md](project-brief.md) | The first school's brief, summarised in English |
| [requirements.md](requirements.md) | Functional and non-functional requirements, roles |
| [data-dictionary.md](data-dictionary.md) | Every table and column of the school's data model; rewritten for PostgreSQL in stage R2 |
| [development.md](development.md) | Local setup, databases, commands, tests (Pest on template databases, isolation suite), lint, Docker compose |
| [cloud-environment.md](cloud-environment.md) | Claude Code cloud environment for any Claude account; setup script in `.claude/cloud/`, versions in `../stack.env` (D-174) |
| [coordination.md](coordination.md) | Parallel work: coordinator, sub-agents in worktrees, workflow mode, parallel coordinator sessions, 250k context limit (D-114, D-173) |
| [reference/app-on-sigrak-servers.md](reference/app-on-sigrak-servers.md) | SIGRAK's guide for running an app on Arumi Studios servers, with SPMB's differences (D-199) |
| [interview/](interview/) | Requirements interview, one file per round |

New documents come with their stage: `servers.md` (S1), module notes (with each module).

Related: [`../CLAUDE.md`](../CLAUDE.md) (agent rules), [`../ai/`](../ai/) (Codex briefs for illustrations and visuals),
[`../CHANGELOG.md`](../CHANGELOG.md).
