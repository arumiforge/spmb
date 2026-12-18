# Next session

Stage R1 is merged into `main`; three coordinator sessions may run **in parallel** (D-173):
**R2** (platform core backend), **R3** (frontend foundation) and **R4** (PDF service). S1 (server pre-flight,
read-only) can run at any time with its earlier prompt (it owns D-180…D-182, `docs/servers.md`,
`scripts/server-preflight.sh`). Paste one block per new session; each does its own stage and stops (D-138). The R2 block is the detailed
coordinator form (wave 0 by the coordinator, then waves of sub-agents with disjoint files); R3 and R4 may follow it.
Shared docs (progress, CHANGELOG, decisions): merge `origin/main` before the last push and keep every session's lines.
Lock files: never hand-merge; after merging `origin/main`, regenerate (`composer update --lock`, `pnpm install`).
Round 5 (2026-12-18) used D-198…D-200: D-201 and D-202 were used too, round 6 used D-203…D-205 (reuse of the previous system); the next free
number after R4's range is D-206. Every session: coordinator
under 200K tokens, sub-agents (`worker` agent) under 150K, chat replies to the owner in short Indonesian (D-200).
S1 also reads `docs/reference/app-on-sigrak-servers.md` (SIGRAK's server guide, D-199: ports from the top of
8100–8199, `/opt/apps/PORTS`, SIGRAK's ops panels); S2 builds compose, `deploy.sh`, backups, `check-app` and
monitoring (D-198) from it.

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja. You are the COORDINATOR of this stage.

Stage: rewrite R2 — platform core backend.
Read first: CLAUDE.md, docs/coordination.md, docs/next-session.md, docs/progress.md, docs/rewrite-plan.md §2.2–2.3,
§5 (settings catalogue), §6 (schema), §7 (modules), §9.3 (leak tests), §13 row R2; decisions D-165, D-169, D-176,
D-178 (its "Open" line), D-126/D-161 (income never leaves the interview), D-167 (support marker), D-200 (limits).
Read by excerpt; do not load whole large files.

Base: origin/main. Branch: your session branch. Push after the first commit and open the PR into main right away
(ready for review, not draft); update it after each wave; never merge it.
PARALLEL RUN with R3 (frontend) and R4 (PDF) in other sessions. Merge origin/main before the last push; in shared
docs keep both sides' lines; never hand-merge lock files (merge, then `composer update --lock` / `pnpm install`).

YOU OWN: D-183…D-187 · migrations 2027_01_02_HHMMSS · app/Platform/**, app/Support/**, app/Tenancy/** (extensions,
incl. ScopePennantTask) · database/migrations/{central,tenant} (your range) · docs/data-dictionary.md ·
composer.json/lock (R4 adds only mpdf/mpdf; R3 may ask you to carry inertiajs/inertia-laravel, laravel/wayfinder,
spatie/laravel-data, spatie/laravel-typescript-transformer — add them if asked, nothing else) · .github/ (R4 may add
only a gotenberg service to ci.yml) · .claude/, CLAUDE.md, stack.env · config/database.php · the PermissionRegistry.
DO NOT EDIT: resources/**, bootstrap/app.php, lang/, SetLocaleAndTimezoneTask, HandleInertiaRequests (R3);
app/Pdf/** (R4). Never hard-code a school (no names, domains or numbers in code or tests); no client preset content
(that is R8).

Decision numbers (suggested use; record each in docs/decisions.md as you settle it):
D-183 settings store · D-184 audit log · D-185 modules, Pennant and plan limits · D-186 preset file format ·
D-187 PostgreSQL schema conventions left open by §6.1 (translated text: `<col>_en/_ar` vs jsonb {id,en,ar} for new
tables; append-only REVOKE for the app role; enum CHECK helper).

LIMITS (D-200): you stay under 200K tokens (at ~160K with work left: commit, push, write the handoff, stop); each
sub-agent under 150K (at ~120K it commits and reports). Sub-agents = `worker` agent, run in the background, waves of
at most 3, each in its own worktree: `scripts/agent-worktree.sh <label> <branch>-<label>` (own test DB prefix).
Use the sub-agent template of docs/coordination.md; give each agent ONLY its files, decisions and the wave-0 contracts.

──────── WAVE 0 — you, before any sub-agent (shared foundations; commit + push) ────────
1. `bash .claude/cloud/setup.sh` if needed, `spmb-services`; `php scripts/composer-seed-github.php`, then
   `composer require laravel/pennant` (MIT); regenerate the lock; THIRD_PARTY_NOTICES.md.
2. config/database.php: a named `maintenance` connection (the `postgres` database of the central cluster); switch
   SchoolDatabaseManager to it; close D-178's open point.
3. app/Support: an enum → CHECK helper for migrations (generalise `SchoolStatus::sqlList()` usage), masking helper
   (last 4 characters), and anything else two agents would both need.
4. Contracts that the wave-1 agents code against (interfaces + empty value objects, no logic):
   - `App\Platform\Settings\Contracts\Settings` (get/set/forget, typed value, source = default|stored|env),
     `SettingScope` enum (platform, plan, school), `SettingDefinition` shape, event `SettingChanged`
     (scope, key, old/new masked, actor).
   - `App\Platform\Modules\Contracts\Module` / abstract `ModuleServiceProvider`: key, label, core flag,
     permissions(), menu() (data only), routes gated by the module's Pennant feature, scheduled jobs, guide
     sections. Core modules (Pengaturan, Pengguna, Profil, Panduan, Riwayat) cannot be switched off.
   - `App\Platform\Audit\Contracts\Auditable` + `AuditActor` (user | platform user | system | console; nullable
     support-session marker filled by R5).
5. `App\Platform\Permissions\PermissionRegistry` collecting permission keys from module providers, plus its test
   (unique keys, `modul.aksi` format, Indonesian label per key). Agents propose keys; only you edit the registry.
6. Migration hours: you 00, a1 01, a2 02, a3 03, b1 04, b2 none. Write the PR description now with the planned API
   names so R3/R4 can code against them.

──────── WAVE 1 — three sub-agents in parallel ────────
a1 SETTINGS STORE — files: app/Platform/Settings/** (not Contracts unless reported), migrations central
   `platform_settings` + tenant `settings` (key, value jsonb, encrypted bool, updated_by, timestamps), tests under
   tests/{Unit,Feature}/Platform/Settings and tests/Isolation/SettingsIsolationTest.php.
   Scope: typed catalogue as code for §5.1 and §5.3 (definitions with type, default, scope, permission, env key,
   secret flag; plan keys of §5.2 are a3's); casting and validation per type; env wins for integrations (source=env,
   read-only); secrets encrypted with Laravel's encrypter (APP_KEY + previous keys), never returned unmasked to a
   presenter (last 4 only); per-school cache through the existing PrefixCacheTask with invalidation on write; no
   static state that survives a request (Octane) — reset on forgetCurrent; dispatch SettingChanged on every change.
   Done when: unit tests per type, env-wins, encryption round trip and masking, cache invalidation; isolation:
   school A's settings and cache are never read on school B, and a setting written during a request is gone from
   memory after the school is forgotten; catalogue keys match §5 exactly (a test compares a list).

a2 AUDIT LOG — files: app/Platform/Audit/**, migrations tenant `audit_logs` + central `central_audit_logs`,
   tests under tests/{Unit,Feature}/Platform/Audit and tests/Isolation/AuditIsolationTest.php.
   Scope: model `AuditLog` (the data behind the later Riwayat module; tenant connection) and `CentralAuditLog`
   (central connection); trait/observer for Auditable models (created/updated/deleted/restored; old/new jsonb with
   only changed attributes); encrypted columns and anything marked sensitive stored as "diubah" without values
   (income per D-126/D-161 never appears); actor resolution (web user, console, queued job with the actor carried in
   the payload, system); request id, IP, user agent; support marker column (nullable, R5 fills it); listener for
   SettingChanged (masked values); append-only: REVOKE UPDATE, DELETE for the app role where the role exists, and
   the model refuses update/delete.
   Done when: tests for each event, redaction, actor in a queued job, settings listener; isolation: an audit row
   written for school A never lands in school B or central.

a3 MODULES + PENNANT + PLAN LIMITS — files: app/Platform/Modules/**, app/Platform/Plans/**,
   app/Tenancy/Tasks/ScopePennantTask.php, migrations tenant `features` (Pennant, tenant connection) + central
   `plans` + `plan_limits`, tests under tests/{Unit,Feature}/Platform/{Modules,Plans} and
   tests/Isolation/PennantIsolationTest.php, tests/Isolation/RouteCoverage additions for its middleware.
   Scope: module registry built from the providers; Pennant feature per module scoped to the current school (fill
   ScopePennantTask: default scope = school, flush Pennant's memory on switch and forget); middleware so a module
   that is off answers 404 and its menu entries, jobs and guide sections disappear (D-147); core modules always on;
   `PlanLimits` service: read §5.2 limits for the school's plan, `school.modules` ⊆ `plan.modules`, a counter check
   API (`allows('applicants_per_year', n)` style) with plain Indonesian refusal messages; no subscription lifecycle
   (R9). Two fake modules in tests only (no real module code).
   Done when: on/off per school, plan cap, core cannot be off, 404 when off; isolation: a feature switched on for
   school A is off for school B, and stays correct across two requests in one Octane worker.

After each agent reports: read the diff, merge --no-ff when its tests pass and the merge is clean, remove the
worktree. End of wave 1: apply the shared-file proposals (registry keys, composer, §5 updates) in one commit;
`composer test`, `composer lint`; push; run `scripts/ci-wait.sh` in the background; fix forward if red.

──────── WAVE 2 — two sub-agents in parallel + you ────────
b1 PRESETS LOADER (format only) — files: app/Platform/Presets/**, database/presets/{umum,demo}/preset.json (neutral
   values only), app/Console/Commands/ (a new `spmb:preset:apply` command; a `--preset` option on
   CreateSchoolCommand and InstallCommand --demo using `demo`), tests under tests/{Unit,Feature}/Platform/Presets.
   Scope: JSON format (version, settings, modules, document types, lists, templates — later stages fill keys)
   validated against the settings catalogue and plan; "add only what is missing", `--overwrite` makes the file win;
   writes through the a1 store and a3 modules so it is audited. Done when: both presets apply to a fresh school,
   re-apply is idempotent, overwrite works, an invalid key fails with a clear message.
b2 DATA DICTIONARY — files: docs/data-dictionary.md only. Rewrite for PostgreSQL per §6.1–6.4: one file with
   sections central / reference / tenant; type mapping; encrypted columns and blind indexes (§6.2); tables built in
   R1 and R2 described exactly as migrated (read the migrations); later tables kept from the old dictionary with the
   new types and marked "planned (Rn)"; translated-text rule from D-187. Done when: every migrated table and column
   is listed and matches; no MySQL types remain.
YOU (meanwhile): rewrite .claude/skills/spmb-module/SKILL.md for Laravel 13 (module layout of §7, provider contract,
permissions via the registry, Pennant gate, settings in the catalogue, audit trait, isolation case per route/job,
tenant connection, migrations per stage range, tests on two presets); update docs/rewrite-plan.md §5 for any key
added or renamed.

──────── FINISH ────────
Done when: unit + feature + isolation tests for settings, modules, limits, audit, presets green; `composer test`
(full), `composer test:isolation`, `composer lint` green; CI green.
Then: docs/progress.md (current state, active work row, session log), CHANGELOG.md, docs/decisions.md (D-183…D-187),
docs/next-session.md: keep R3/R4 lines; add the R2 result and the API names R5/R6/R8 will use; if you are the last
of R2/R3/R4 to finish, write the R5 ∥ R6 ∥ S2 prompts (plan §13) with their D-number ranges from D-206.
Commit as Arumi Studios (Conventional Commits, no AI attribution), merge origin/main, regenerate locks if needed,
push, ci-wait, read back the PR body and tell me in Indonesian to remove the proxy footer by hand. Then stop.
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

**R3 result (PR #99, `claude/r3-frontend-foundation`)**: done; D-188…D-192. What later stages use:
- Pages live in `app/Modules/<Owner>/Pages/<Name>.tsx`, rendered as `Inertia::render('<Owner>/<Name>')`; layouts via
  `Page.layout` (`AdminLayout`, `PublicLayout`, `AuthLayout` in `resources/js/layouts`).
- Public pages: `App\Http\Frontend\PublicRoute::get('slug', …)` registers `/slug`, `/en/slug`, `/ar/slug` with
  SSR (D-188, D-189); admin pages stay client-rendered. Translations: `lang/<locale>/<File>.php`, shared per route with
  the `lang:<File>` middleware, read with `useT()` (`t('File.key')`, `t.or`).
- Shared props: `App\Http\Data\*Data` (laravel-data) → `resources/js/types/generated.d.ts` via `composer types`
  (committed, CI checks drift, D-190). Routes: Wayfinder (generated, not committed) wrapped by `resources/js/lib/route.ts`.
- Kits: `resources/js/components/{ui,spmb}` (PageLayout + "Isi halaman" rail, FoldingCard, SettingsSection, Stepper,
  Timeline, DataTable with phone cards); rules in `.claude/skills/spmb-ui`.
- Stubs marked `R2:` (enabled languages, school branding, timezone, features) wait for R2's settings and modules.
- Production SSR container belongs to S2's compose (dev service is in `compose.dev.yaml`).

R4 result (PR #101, D-193…D-197): `App\Pdf\Contracts\PdfRenderer::render(PdfDocument, PdfContext)`; templates in
`resources/pdf` on `base.css` (CSS subset, DejaVu Sans, A4/F4); engines Gotenberg, mPDF, browser (Download only);
`App\Pdf\Archive\PdfArchiver::archive()/verify()`. For R5: bind `App\Pdf\Contracts\EngineSettings` to the
settings store (keys in D-194). For the frontend: add `resources/js/pdf/browser.js` to the Vite inputs and set the
default of `pdf.browser.entry`. Open points in `docs/progress.md` (Next steps).

After the wave: R5 ∥ R6 ∥ S2 (plan §13), prompts written by the last of R2/R3/R4 to finish.
