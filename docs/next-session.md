# Next session

R1–R4 are merged; R6 (PR #102) and S2 (PR #103) are merged; R5 is done on PR #104 (waits for the owner's merge).
Start the next two coordinator sessions **in parallel** (D-173) once PR #104 is merged: **R7** (central panel I) and
**R8** (Pengaturan + presets). Paste one block per new session; each does its own stage and stops (D-138). S1
(server pre-flight) and the first staging deploy (`docs/deployment.md` §4) can run whenever the owner can run the
server commands.
Free D-numbers: R7 D-219…D-223, R8 D-224…D-228; D-229 is taken (decorative SVGs through Vite), so the next free
number is D-230.
Shared docs (progress, CHANGELOG, decisions, this file): merge `origin/main` before the last push and keep every
session's lines. Lock files: never hand-merge; after merging `origin/main`, regenerate (`php
scripts/composer-seed-github.php`, `composer update --lock`, `pnpm install`). Shared code both stages touch:
`config/spmb-settings.php` (R7 adds `platform.*` keys only, R8 school keys only, each in its own block),
`tests/Isolation/RouteCoverage.php` (one `// R7` / `// R8` block each), `bootstrap/providers.php` (one line each),
generated types (regenerate after merging). Every session: coordinator under 200K tokens, `worker` sub-agents under
150K, waves of at most 3 with disjoint files (`docs/coordination.md`), chat replies to the owner in short Indonesian
(D-200). The last of R7/R8 to finish writes the R9 ∥ R10 prompts here (plan §13) with D-numbers from D-230.

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja. You are the COORDINATOR of this stage.
Stage: rewrite R7 — central panel I (docs/rewrite-plan.md §13 row R7; D-166, D-167, D-203, D-216; R5 result below).
Base: origin/main (with PR #104 merged). Own branch; push after the first commit, open the PR into main right away
(ready for review), update it after each wave, never merge it.
PARALLEL RUN with R8. You own D-219…D-223, migrations 2027_01_07_HHMMSS (central), and: app/Central (except
Support, which you may only call), app/Modules/Platform*, resources/js/pages/Platform, lang/<locale>/Platform*.php,
the central `/` (PlatformHomeController: landing page for guests, platform home for Platform Admins), Horizon and
Sentry setup, tests for those. Do not edit app/Modules/Pengaturan, database/presets, clients/ (R8), deploy/ except
the env template lines your new keys need.
Scope: Sekolah (list, create through a provisioning wizard with live log, retry and the provisioning checklist of
D-203, suspend/archive status only; billing is R9), Domain (checklist, Cloudflare automation behind an interface
with a fake client in tests, status check), "Kondisi server" page (D-203: reads `/kesehatan` facts, no shell),
platform settings page (`platform.*` keys of §5), landing page on the central host (three languages, SSR). From
D-216: install Horizon (dashboard for Platform Admins only), `sentry/sentry-laravel` with D-198's scrubbing, `POST
/errors` for the frontend. Every page behind `auth:platform`; name routes for the first central host only.
Platform Admin sees no children's data. Never hard-code a school.
Done when: a browser test provisions a school end to end; domain checks run against the fake Cloudflare client;
isolation cases for every new route; composer test, test:isolation, lint, pnpm build, test:browser green; CI green.
Then: progress, CHANGELOG, decisions, the R7 result lines in docs/next-session.md, commit as Arumi Studios (no AI
attribution anywhere), merge origin/main, push, ci-wait; read back the PR body and tell the owner in Indonesian
to remove the proxy footer by hand. Then stop.
```

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja. You are the COORDINATOR of this stage.
Stage: rewrite R8 — Pengaturan + presets (docs/rewrite-plan.md §13 row R8 and §5; D-203…D-205; R2/R5 results below).
Base: origin/main (with PR #104 merged). Own branch; push after the first commit, open the PR into main right away
(ready for review), update it after each wave, never merge it.
PARALLEL RUN with R7. You own D-224…D-228, migrations 2027_01_08_HHMMSS (tenant), and: app/Modules/Pengaturan,
database/presets, clients/ (read), lang/<locale>/Pengaturan.php, the school dashboard's setup checklist, tests for
those. Do not edit app/Central, app/Modules/Platform*, resources/js/pages/Platform (R7).
Scope: school settings pages from the catalogue (identity, branding, languages, time zone, academic years,
classes/statements, waves, number strategy, document types, form builder, flows, module switches within the plan,
PDF engines), each guarded by its permission from §5; setup checklist on the dashboard (D-203); presets `umum` and
`demo` filled (demo data of D-205) and the first client's preset built from `clients/` as data only (no school
name, domain or number in code or tests; tests use neutral presets or fixtures). Every change audited; settings
first (§5 catalogue with default and scope).
Done when: a school set up from each preset passes the settings tests; the client preset reproduces the client's
`setup.json` from the `react` branch (`clients/<client>/setup.json`); isolation cases for every new route; composer test, test:isolation, lint, pnpm build green; CI green.
Then: progress, CHANGELOG, decisions, the R8 result lines in docs/next-session.md, commit as Arumi Studios (no AI
attribution anywhere), merge origin/main, push, ci-wait; read back the PR body and tell the owner in Indonesian
to remove the proxy footer by hand. Then stop.
```

Results of the finished stages (APIs later stages use):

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
- R3's `R2:` stubs (languages, branding, time zone, features) were replaced in R5 by the settings store and modules.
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


R6 result (PR #102, `igi/optimistic-darwin-avek2a`, D-211…D-214) — APIs for R7 (forms), R8 and later stages:
- Reference data (read-only, `reference` connection): `App\Modules\Referensi\Models\{Region, ReferenceSchool,
  ReferenceVersion}`; writes throw `ReferenceIsReadOnly`; only `php artisan referensi:import [--force]
  [--only=wilayah|sekolah-sd-mi]` writes, through `reference_owner`. Search text: `Support\SearchName::of()`.
- Public JSON lookups for forms (school hosts, no account, send `Accept: application/json`, show your own text for
  404/429): `GET /sekolah-asal/cari?q=` (`referensi.sekolah-asal.cari`; national + the school's local list),
  `GET /wilayah/daftar?induk=` and `GET /wilayah/cari?q=&tingkat=`. Server side: `Search\OriginSchoolSearch`,
  `RegionDirectory`, `RegionSearch`, `ReferenceSchoolSearch` (reference rows only).
- A school's own origin schools: tenant `origin_schools_local` (`Models\OriginSchoolLocal`, audited), staff page
  `/admin/referensi/sekolah` behind `can:referensi.kelola` (R5's roles grant it). Applicant rows should keep
  `origin_school_reference_id` or a local id plus the typed name (data dictionary).
- Audit: `AuditActor::guest()` / `AuditActorType::Guest` for requests without a user; `AuditActor::key()` labels an
  actor (used by `pdf_archive.created_by`); `AuditEvent::Imported` for bulk loads.
- Platform page `/referensi` (central hosts) is behind `auth:platform` (R5 replaced R6's stand-in).
- Tooling: module `Data` classes and `Enums` are in `composer types`; `composer test:slow` (group `slow`, own CI step).

R5 result (PR #104, `igi/magical-mayer-dumeod`, D-206…D-210) — for R7 onwards:
- Guards: `web` (staff, `User`, tenant) and `platform` (`Central\Models\PlatformUser`, central); `Auth\AuthContext`
  picks guard, password broker and passkey relying party per host (Octane-safe). `Auth\Accounts::current()` gives the
  signed-in account of the host; `Accounts::isSupport($user)` marks a support user. Fortify and passkey package
  routes are off; the pages are ours (`app/Auth/routes.php`: `/masuk`, two-step, passkey, forgot/reset, forced
  password change).
- A staff page: `Route::middleware(['auth:web', 'lang:<Page>'])` plus `can:<permission>`; the `web` group already runs
  `account.active`, `account.password` and `account.two-factor`. A platform page: `auth:platform` on each central
  host, named for the first central host only (`route:cache` rejects a name used twice; `tests/Feature/Routing/
  RouteNamesTest.php`).
- Roles: `Auth\Roles\SchoolRoles` (catalogue of D-130), `SchoolRole` enum, `RoleSynchronizer` / `spmb:roles:sync`
  (run after a module adds permissions). Check permissions only, never role names; a module's permissions grant
  nothing while it is switched off. `security.two_factor_required_roles` (default Super Admin) via `TwoFactorRoles`.
- Tests: `tests/Support/StaffAccounts` (staff with roles; only Super Admin gets two-step), `SignInSession`,
  `SupportFixtures`, `AuthProbeRoutes`; browser specs in `tests/Browser/specs` with fixtures in
  `tests/Browser/Fixtures` (`composer test:browser`, CI job `browser`). `TestCase` calls `withoutVite()`: CI runs the
  PHP suite without a build.
- Support access (D-209): `Central\Support\SupportAccess` (grant, plan check, roles), signed hand-over, support
  sessions with a "Mode bantuan" banner; audit actor `AuditActor::platformUser(..., supportSessionId)`.
- Pages: Pengguna (`/pengguna`, Keamanan and Akses dukungan), Profil (core module `app/Modules/Profil`, routes in
  `app/Auth/routes.php` so both hosts get them), Platform Admin accounts (`app/Central/Admins`, `/admin-platform`),
  platform home `/` (the central `GET /` 500 of S2 is gone). A platform page adds its item to
  `App\Central\PlatformMenu`; a school page adds a `MenuItem` in its module provider.
- Settings wiring: branding, languages, time zone and modules come from the settings store and `ModuleManager`;
  `App\Pdf\Contracts\EngineSettings` is `SchoolEngineSettings` (`pdf.engine.<document>`, `pdf.fallback`,
  `plan.pdf_engines`, `platform.pdf.gotenberg_url`); `AssignRequestId` sets `X-Request-Id`.
- Open: sessions of a deactivated account or after a new temporary password end on the next request only (no
  session sweep); `pengguna.delete` is unused (no hard delete); the Pengguna POST routes have no throttle (Admin
  Platform's have 20/min); `AccountActions`/`TempPassword` exist in Pengguna and AdminPlatform (one shared component
  later); AdminPlatform, Profil and ReferensiPlatform text is Indonesian only; guide pages for Pengguna, Keamanan and
  Profil (R20).

S2 result (PR #103, `igi/dazzling-albattani-uebmia`, D-215…D-218) — for R7/R8 and the server stages:
- Stack: `deploy/compose.yaml` (+ `compose.ops.yaml`), app image `:<sha12>` and SSR image `:ssr-<sha12>`
  (Dockerfile target `ssr`); server CLI `deploy/server/spmb` and `check-app`; template `deploy/app.env.example`;
  operator guide `docs/deployment.md`; server facts `docs/servers.md`; skill `spmb-deploy`.
- A new env key goes into `deploy/app.env.example` (generated secrets as `KEY=CHANGE_ME`) and, if a container needs
  it explicitly, into compose. A new service needs the hardening anchors and changes in `tests/deploy/stack.sh` and
  `tests/deploy/run.sh`. CI proves every change with `spmb check` against the CI images.
- `GET /kesehatan` (central, server-only) reports central, reference, valkey, valkey_cache, storage, ssr and
  gotenberg; extend it in `app/Http/Controllers/Health/KesehatanController.php` when a stage adds a required service.
- For the R7 prompt (D-216): install Horizon (the `horizon` container runs `queue:work` until then), add the
  `sentry/sentry-laravel` SDK with D-198's scrubbing and `POST /errors`. (The central `GET /` 500 is fixed by R5's
  platform home page.)
- Waiting on the owner: S1 pre-flight, then `docs/deployment.md` §4 (first staging deploy with demo schools and the
  reference data (`spmb reference`) behind Access). Open before go-live: separate migration-owner and runtime database roles (D-217); pgBackRest WAL to R2 in
  stage S4.
