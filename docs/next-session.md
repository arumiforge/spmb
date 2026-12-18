# Next session

Stage R1 is merged into `main`; three coordinator sessions may run **in parallel** (D-173):
**R2** (platform core backend), **R3** (frontend foundation) and **R4** (PDF service). S1 (server pre-flight,
read-only) can run at any time with its earlier prompt (it owns D-180…D-182, `docs/servers.md`,
`scripts/server-preflight.sh`). Paste one block per new session; each does its own stage and stops (D-138). R2 (PR #100) and R4
(PR #101, merged) are done; their results are below. R3 follows the coordinator form of `docs/coordination.md`
(wave 0 by the coordinator, then waves of sub-agents with disjoint files).
Shared docs (progress, CHANGELOG, decisions): merge `origin/main` before the last push and keep every session's lines.
Lock files: never hand-merge; after merging `origin/main`, regenerate (`composer update --lock`, `pnpm install`).
Round 5 (2026-12-18) used D-198…D-200: D-201 and D-202 were used too, round 6 used D-203…D-205 (reuse of the previous system); the next free
number after R4's range is D-206. Every session: coordinator
under 200K tokens, sub-agents (`worker` agent) under 150K, chat replies to the owner in short Indonesian (D-200).
S1 also reads `docs/reference/app-on-sigrak-servers.md` (SIGRAK's server guide, D-199: ports from the top of
8100–8199, `/opt/apps/PORTS`, SIGRAK's ops panels); S2 builds compose, `deploy.sh`, backups, `check-app` and
monitoring (D-198) from it.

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

R2 result (PR #100, D-183…D-187) — APIs for R5, R6 and R8:
- Settings: `App\Platform\Settings\SettingsCatalogue` (definitions from `config/spmb-settings.php`, §5),
  `SchoolSettings` / `PlatformSettings` `get/set/forget` (environment > stored > default; secrets encrypted; every
  change audited). New settings go into the catalogue and §5 first.
- Audit: models use `AuditsChanges` + implement `Auditable`; `AuditLogger::school()/central()` for other events;
  the actor comes from `AuditActorResolver` (implement `App\Platform\Audit\Contracts\ProvidesAuditActor` on
  `PlatformUser` in R5); queued jobs carry actor and request id.
- Modules: a module is a `ModuleServiceProvider` (key, label, permissions, menu, guideSections, routes, schedule)
  collected by `ModuleRegistry`; routes behind `module:<key>`; check with `ModuleManager::isEnabled()`, switch with
  `enable/disable/sync`; never raw `Feature::active`. Plans: `PlanLimits::limit()/allows()/assertAllows()` with
  `PlanLimitKey`.
- Presets: `PresetLoader::load()`, `PresetApplier::check()/apply()`; `spmb:preset:apply`, `spmb:school:create
  --preset=`. R8 adds client presets and fills `document_types`, `lists`, `templates`.
- Schema: `App\Support\Database\EnumCheck`, `AppendOnly`, `App\Support\Casts\Translations`; the `maintenance`
  connection; `docs/data-dictionary.md`; `.claude/skills/spmb-module` describes the module recipe.
- Open points for later stages: `docs/progress.md` (Next steps, "From R2").

After the wave: R5 ∥ R6 ∥ S2 (plan §13), prompts written by the last of R2/R3/R4 to finish.
