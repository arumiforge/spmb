# Next session

After the owner merges the stage R1 PR into `main`, three coordinator sessions may run **in parallel** (D-173):
**R2** (platform core backend), **R3** (frontend foundation) and **R4** (PDF service). S1 (server pre-flight,
read-only) can run at any time with its earlier prompt (it owns D-180…D-182, `docs/servers.md`,
`scripts/server-preflight.sh`). Paste one block per new session; each does its own stage and stops (D-138).
Shared docs (progress, CHANGELOG, decisions): merge `origin/main` before the last push and keep every session's lines.
Lock files: never hand-merge; after merging `origin/main`, regenerate (`composer update --lock`, `pnpm install`).
Round 5 (2026-12-18) used D-198…D-200: D-201 and D-202 were used too; the next free number after R4's range is D-203. Every session: coordinator
under 200K tokens, sub-agents (`worker` agent) under 150K, chat replies to the owner in short Indonesian (D-200).
S1 also reads `docs/reference/app-on-sigrak-servers.md` (SIGRAK's server guide, D-199: ports from the top of
8100–8199, `/opt/apps/PORTS`, SIGRAK's ops panels); S2 builds compose, `deploy.sh`, backups, `check-app` and
monitoring (D-198) from it.

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja. You are the coordinator of this stage.
Stage: rewrite R2 — platform core backend (docs/rewrite-plan.md §13 row R2; §5, §6, §7; D-165, D-169, D-176, D-178).
Base: origin/main. Own branch; push after the first commit, open the PR into main, never merge it.
PARALLEL RUN with R3 and R4. You own D-183…D-187, migrations 2027_01_02_HHMMSS, and: app/Platform, app/Support,
app/Tenancy (extensions), database/migrations/{central,tenant} (your range), docs/data-dictionary.md,
composer.json/lock (R4 adds only its own PDF packages), .github/ (R4 may add only a gotenberg service to ci.yml),
.claude/, CLAUDE.md, stack.env, the PermissionRegistry. Do not edit resources/, bootstrap/app.php (R3), app/Pdf (R4).
Scope: settings store (typed catalogue §5, scopes, env wins, encryption, audit), Pennant per school (fill
ScopePennantTask) + PlanLimits, audit log (observers, Riwayat model), PermissionRegistry, module service provider
contract, presets loader (format only), named `maintenance` DB connection, data dictionary for PostgreSQL;
rewrite the spmb-module skill. Every new route/job gets an isolation case (tests/Isolation/RouteCoverage).
Done when: unit + feature + isolation tests for settings, modules, limits, audit green; composer lint; CI green.
Then: progress, CHANGELOG, decisions, next-session (R5 ∥ R6 ∥ S2), commit as Arumi Studios, push, ci-wait, stop.
```

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja. You are the coordinator of this stage.
Stage: rewrite R3 — frontend foundation (docs/rewrite-plan.md §13 row R3; §2.6, §8; D-109, D-136, D-142, D-175).
Base: origin/main. Own branch; push after the first commit, open the PR into main, never merge it.
PARALLEL RUN with R2 and R4. You own D-188…D-192, migrations 2027_01_03_HHMMSS (if any), and: resources/js,
resources/css, resources/views, resources/img, public/assets, resources/icons.json, vite.config.ts, tsconfig*,
eslint/prettier/vitest configs, package.json/pnpm-lock.yaml (pnpm only; R4 adds only its PDF packages),
app/Http/Middleware/HandleInertiaRequests.php, bootstrap/app.php, lang/, SetLocaleAndTimezoneTask. Not composer
files except inertiajs/inertia-laravel, laravel/wayfinder, spatie/laravel-data + typescript-transformer: ask R2's
PR to carry them, or add them and regenerate composer.lock after merging origin/main.
Scope: Vite 8, Tailwind v4 theme, shadcn kits + Hugeicons from pro/ (adapted, D-136), layouts, art and icons copied
from the react branch, Inertia 3 + SSR entry (Node 26) and an ssr service in compose.dev.yaml, Wayfinder (wrapped),
laravel-data → TypeScript, i18n ID/EN/AR + RTL, error pages with "Baca Panduan", DataTable card layout on phones,
ESLint/Prettier/Vitest; rewrite the spmb-ui skill.
Done when: a demo public page (SSR, three languages) and a demo admin page render on a demo school host; Vitest +
typecheck + build green; CI green (add js lint/test steps through R2's coordinator or in your own ci.yml lines).
Then: progress, CHANGELOG, decisions, next-session lines for R3, commit as Arumi Studios, push, ci-wait, stop.
```

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja. You are the coordinator of this stage.
Stage: rewrite R4 — PDF service (docs/rewrite-plan.md §13 row R4; §2.7; D-164 mPDF, D-170, D-179).
Base: origin/main. Own branch; push after the first commit, open the PR into main, never merge it.
PARALLEL RUN with R2 and R3. You own D-193…D-197, migrations 2027_01_04_HHMMSS, and: app/Pdf, resources/pdf,
resources/js/pdf, tests/Feature/Pdf; you may add ONLY mpdf/mpdf to composer.json and pdfmake, html-to-pdfmake,
pdfjs-dist to package.json (regenerate locks after merging origin/main), a gotenberg service in compose.dev.yaml
and in .github/workflows/ci.yml (GOTENBERG_VERSION from stack.env). THIRD_PARTY_NOTICES.md: your packages.
Scope: PdfRenderer, Gotenberg/mPDF/browser (pdfmake) drivers, CSS-subset base, fallback chain, engine resolver
(setting stub until R2's settings land), pdf_archive (SHA-256), test harness with a pdftotext check.
Done when: a sample document renders on all three engines (text check), fallback test green; CI green.
Then: progress, CHANGELOG, decisions, next-session lines for R4, commit as Arumi Studios, push, ci-wait, stop.
```

After the wave: R5 ∥ R6 ∥ S2 (plan §13), prompts written by the last of R2/R3/R4 to finish.
