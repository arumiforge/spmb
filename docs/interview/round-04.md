# Interview — Round 4 (2026-12-17)

Focus: the owner's decision to rewrite SPMB on a new stack as a multi-school service. The owner (Arumi Studios) gave
the answers in one briefing on 2026-12-17, with versions checked that day; stage 0 of the rewrite turned them into
D-164…D-174 and `docs/rewrite-plan.md`. Questions asked during stage 0: R4-12, R4-16, R4-17, R4-18.

## Answers (owner, 2026-12-17)

| # | Question | Answer | Decision |
| --- | --- | --- | --- |
| R4-1 | Continue the previous system or rewrite? | Total rewrite on a new stack. No deadline: nothing goes live until the whole system is finished and tested. No old data to move: the new system starts empty. Overhaul stages 16–19 are cancelled. | D-164, D-171 |
| R4-2 | Which stack? | Laravel 13, PHP 8.5 (8.6 as a non-blocking CI job), FrankenPHP + Octane (worker mode, auto-HTTPS off behind the tunnel), PostgreSQL 18 (19 after 19.2), Valkey 9 (not Redis 8: licence), Horizon, Node 26 LTS for SSR, React 19 + TypeScript 6 strict + Inertia 3 + SSR, Vite 8, Tailwind v4, shadcn studio + Hugeicons Pro from `pro/`, Wayfinder, laravel-data + typescript-transformer, Fortify + passkeys + laravel-permission, Pennant, OpenSpout, Prism; Pest 5, Larastan max, Pint, Rector, ESLint, Prettier, Vitest, Playwright | D-164 |
| R4-3 | Licences | Everything MIT/BSD/Apache/ISC except mPDF (GPL-2.0-only, approved: the app is offered as a service, not distributed) and PostgreSQL (PostgreSQL licence) | D-164 |
| R4-4 | One school per installation, or many? | One repository, one application, many schools. A database per school on one PostgreSQL cluster per environment, plus a central and a shared reference database. Leak tests in CI. Room to move a big school to its own cluster later | D-165 |
| R4-5 | Domains | Central app on `portalspmb.com`. Each school brings its own domain into the same Cloudflare account; the central panel stores it and offers a checklist plus optional automation with a scoped Cloudflare token. No subdomains for schools, no Cloudflare for SaaS. Al Ma'ruf keeps `spmbsmpnualmarufkudus.web.id` (moved at go-live). Staging on `staging.portalspmb.com` and `staging-<school>.portalspmb.com`, behind Cloudflare Access | D-166 |
| R4-6 | Accounts and roles | One account = one school. No foundation level yet (keep the model open). Platform Admin (Arumi Studios) in the central database sees no children's data by default. Each school has its own Super Admin and the D-130 roles. Applicants keep having no account (D-008). Support access only when the school's Super Admin switches it on with an end time; signed one-time hand-over; every action in the school's audit log | D-167 |
| R4-7 | Subscriptions | Plans with prices, periods and limits defined in the central panel; per-school subscription lifecycle trial → active → grace → read-only → suspended → archived; manual payments (proof upload or recorded by the platform admin, confirmed, invoice and receipt PDFs); reminders; never cut a school off during an open registration wave; no payment gateway | D-168 |
| R4-8 | How different may schools be? | Al Ma'ruf is one way of using SPMB. Never `if school == …`. Four layers: settings, forms and flows as data, modules per school (limited by plan), strategies for rules that really differ. Presets, the first one "SMP NU Al Ma'ruf" from `clients/smp-nu-al-maruf-kudus`. A catalogue of every setting with default and scope | D-169 |
| R4-9 | PDF | One `PdfRenderer` interface; Gotenberg, mPDF and a browser engine; one HTML template per document in a CSS subset; engine per document type in the panel, limited by plan; fallback chain; bulk, email attachments and archived proofs always on the server; PDF.js only for viewing | D-170 |
| R4-10 | Features | Parity with D-115…D-163 / `react` stages 1–15 first, then payments, equipment and reports. Reuse React pages, language files, the data dictionary, e2e scenarios, Codex art and guide texts from `react` | D-171 |
| R4-11 | Servers and deploy | Production on `sigrak-1` (Ubuntu 26.04.1, 8 vCPU, 24 GB, shared with other apps), staging on a separate shared server (read-only pre-flight first). Own compose project per environment under `/opt/apps/spmb`, own PostgreSQL 18, Valkey, app, Horizon, scheduler, SSR, Gotenberg; limits per container; port from `/opt/apps/PORTS`; never restart Docker or touch other apps. Images built in CI, pushed to GHCR, servers only pull. Follow Fondasi and the server's conventions | D-172 |
| R4-12 | Open PR #83 (art iso-ikon 122–131) before `react` goes into `main`? | Asked in stage 0: the owner merges it into `react` (overtaken by R4-17: `react` does not go into `main`) | — |
| R4-13 | Repository and process | One repo, work from `main`; stage 1 clears the old code (how the previous system stays reachable: R4-17). Keep `docs/`, `ai/`, `pro/`, `clients/`, skills (rewritten later). D-138 and D-114 stay; parallel coordinator sessions allowed with reserved numbers and disjoint files. Renovate (grouped weekly patch/minor, majors one PR each) + one versions file `stack.env` + CI gates (audits, Trivy, Larastan, tests) | D-173 |
| R4-14 | Claude cloud environment | Keep the bootstrap that runs `spmb/.claude/cloud/setup.sh`; make the script stack-aware (Laravel path with PostgreSQL 18 tuned for tests, Valkey, Node 26, FrankenPHP, versions from `stack.env`; otherwise the path for the previous code unchanged) | D-174 |
| R4-16 | How much may one session do? (owner, during stage 0) | One session may work with parallel sub-agents, or switch to a workflow coordinator mode when a stage needs it. The context of every job is at most 250k tokens | D-173 |
| R4-17 | Is a `ci4-final` tag needed? (owner, during stage 0) | No: the owner wants no trace of the past stack in `main`. The previous system is not merged into `main` and gets no tag; the `react` branch stays read-only as a temporary reference for reuse and is deleted after the last stage that reuses it (R20). The PR `react` → `main` was closed | D-173 |
| R4-18 | What happens to old documentation and logs? (owner, during stage 0) | Removed in stage 0: documents of the previous system, interview rounds 1–3, module notes, the old changelog and session logs. `decisions.md` keeps only the decisions in force, condensed, with their numbers; requirements, project brief and data dictionary stay until their stage rewrites them | D-173 |
| R4-15 | Legal and monitoring | UU PDP and legal documents are handled by the owner with a lawyer outside the repository: write no legal documents; keep the technical safeguards (D-126 income rules, audit log, encryption). External monitoring is skipped for now | D-164 (consequences) |

## Points settled in stage 0 without a new question

Facts found while checking versions on 2026-12-17 (`docs/rewrite-plan.md` §1) and the choices the owner left to the
plan. Each is recorded in the decision named.

| Point | Settled as | Decision |
| --- | --- | --- |
| Tenancy package | spatie/laravel-multitenancy 4.x; stancl/tenancy 3.10 compared and not chosen (its v4 is not stable) | D-165 |
| Cluster backups | pgBackRest (MIT, PG 18/19 support, R2 retry handling) rather than WAL-G | D-165 |
| Browser PDF engine | pdfmake with html-to-pdfmake (both MIT): the only one of the three that can take the shared HTML template; none of the three shapes Arabic, and PDFs stay Indonesian (D-109) | D-170 |
| Gotenberg version | Gotenberg is at 9.x (9.15.0), not 8.x | D-164, `stack.env` |
| PostgreSQL 19 | 19.0 is out (2026-11-19); stay on 18 until 19.2 as the owner said | D-164 |
| TypeScript 7 | 7.0 is out; typescript-eslint supports < 6.1, so TypeScript stays on 6.0.x | D-164 |
| Pre-1.0 packages | Wayfinder 0.1.x and Prism 0.10x are below 1.0: pinned to minor versions, wrapped behind small own interfaces | D-164 |
| Renovate and the sole-contributor rule | The hosted Renovate app would add a bot contributor (D-003): Renovate runs in GitHub Actions under the Arumi Studios account and git identity instead | D-173 |
| Server secrets file name | Fondasi calls the server env file `stack.env`; in SPMB that name is the versions file, so the server file is `app.env` | D-172 |
