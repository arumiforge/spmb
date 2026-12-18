# Next session

R1, R2 (PR #100), R3 (PR #99) and R4 (PR #101) are merged; R6 is done on PR #102 (waits for the owner's merge). Start the next
three coordinator sessions **in parallel** (D-173) once PR #100 is merged: **R5** (auth and accounts), **R6**
(Referensi) and **S2** (staging stack). Paste one block per new session; each does its own stage and stops (D-138).
S1 (server pre-flight, read-only; D-180…D-182) can still run whenever the owner can run the server commands; S2
does not need S1 for its files, only for the first staging deploy.
Free D-numbers: R5 D-206…D-210, R6 D-211…D-214, S2 D-215…D-218; the next free number after that is D-219.
Shared docs (progress, CHANGELOG, decisions, this file): merge `origin/main` before the last push and keep every
session's lines. Lock files: never hand-merge; after merging `origin/main`, regenerate (`php
scripts/composer-seed-github.php`, `composer update --lock`, `pnpm install`). Every session: coordinator under 200K
tokens, `worker` sub-agents under 150K, waves of at most 3 with disjoint files (`docs/coordination.md`), chat
replies to the owner in short Indonesian (D-200). The last of R5/R6/S2 to finish writes the R7 ∥ R8 prompts here
(plan §13) with D-numbers from D-219.

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja. You are the COORDINATOR of this stage.
Stage: rewrite R5 — auth and accounts (docs/rewrite-plan.md §13 row R5; D-021, D-024, D-130, D-145; R2 APIs below).
Base: origin/main (with PR #100 merged). Own branch; push after the first commit, open the PR into main right away
(ready for review), update it after each wave, never merge it.
PARALLEL RUN with R6 and S2. You own D-206…D-210, migrations 2027_01_05_HHMMSS, and: app/Modules/{Pengguna,Profil},
app/Auth, app/Central/Support, app/Central/Models/PlatformUser.php, config/fortify.php, the auth routes and pages,
lang/<locale>/{Auth,Pengguna,Profil}.php, tests for those; you may add laravel/fortify and a passkey package
(MIT/BSD/Apache/ISC only; THIRD_PARTY_NOTICES.md) to composer.json. Do not edit app/Modules/Referensi,
database/reference (R6), deploy/, docker/, Dockerfile (S2).
Scope: Fortify (email or username, 2FA with recovery codes, forced password change), passkeys, the roles of D-130
per school as permissions in the module registry, Pengguna + Profil pages (kits and layouts from R3), platform guard
and platform admins, support access (grant, signed hand-over, marked sessions, audit). Also the open points that
fall to R5: PlatformUser implements ProvidesAuditActor; bind App\Pdf\Contracts\EngineSettings to SchoolSettings and
PlanLimits (D-194 keys); replace R3's `R2:` stubs (languages, branding, timezone, features) with the settings store
and ModuleManager; an X-Request-Id middleware for the audit resolver. Platform Admin sees no children's data
without a support grant; never hard-code a school; no client preset content (R8).
Done when: browser tests for sign-in, 2FA, passkey (virtual authenticator) and support hand-over; isolation cases
for both guards and every new route; composer test, test:isolation, lint, pnpm build green; CI green.
Then: progress, CHANGELOG, decisions, the R5 result lines in docs/next-session.md, commit as Arumi Studios (no AI
attribution anywhere), merge origin/main, push, ci-wait; read back the PR body and tell the owner in Indonesian
to remove the proxy footer by hand. Then stop.
```

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja. You are the COORDINATOR of this stage.
Stage: rewrite R6 — Referensi (docs/rewrite-plan.md §13 row R6; reference DB of D-164; R2 APIs below).
Base: origin/main (with PR #100 merged). Own branch; push after the first commit, open the PR into main right away
(ready for review), update it after each wave, never merge it.
PARALLEL RUN with R5 and S2. You own D-211…D-214, migrations 2027_01_06_HHMMSS (reference and tenant), and:
app/Modules/Referensi, database/reference, lang/<locale>/Referensi.php, tests for those. Do not edit app/Auth,
app/Modules/{Pengguna,Profil}, app/Central/Support (R5), deploy/, docker/, Dockerfile (S2). If you need a
permission check before R5 lands, gate through the module permissions in the registry, not a role name.
Scope: reference DB import of regions and SD/MI from the bundled lists (old lists on the `react` branch), search
endpoints with pg_trgm, local origin schools per school (tenant), Referensi pages (platform: reference data;
school: its local list) with R3's kits. Decide the guest actor for public lookups (`AuditActorType::Guest` or
`system('guest')`, open point from R2) and the `pdf_archive.created_by` convention (R4 open point). Reference data
on the `reference` connection only; a school cannot write it.
Done when: import counts match the manifests; search tests; "school cannot write reference" and isolation cases for
every new route; composer test, test:isolation, lint, pnpm build green; CI green.
Then: progress, CHANGELOG, decisions, the R6 result lines in docs/next-session.md, commit as Arumi Studios (no AI
attribution anywhere), merge origin/main, push, ci-wait; read back the PR body and tell the owner in Indonesian
to remove the proxy footer by hand. Then stop.
```

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja. You are the COORDINATOR of this stage.
Stage: S2 — staging stack (docs/rewrite-plan.md §10.1 and §13 row S2; D-166, D-172, D-198, D-199;
docs/reference/app-on-sigrak-servers.md; skill spmb-deploy).
Base: origin/main (with PR #100 merged). Own branch; push after the first commit, open the PR into main right away
(ready for review), update it after each wave, never merge it.
PARALLEL RUN with R5 and R6. You own D-215…D-218, no migrations, and: deploy/, docker/, Dockerfile, compose files
for staging/production, the `spmb` CLI, the `app.env` template, docs/deployment.md, docs/servers.md (shared with
S1: keep its lines), the image and deploy jobs in .github/workflows/ci.yml. Do not edit app/ or resources/ except a
health endpoint you agree in the PR body.
Scope: production Dockerfile and compose (read-only containers, fixed web workers, ports from the top of 8100–8199
and /opt/apps/PORTS, Debian image kept), the production SSR container (R3 open point), Gotenberg service (R4),
`spmb` CLI (deploy, backup, restore, check, logs), check-app and monitoring of D-198, `app.env` template, GHCR
read-only pull token (owner action), first staging deploy with 2–3 demo schools once S1's pre-flight is done.
Never run commands on a server yourself: write them for the owner.
Done when: the stack runs locally with the CI image (`spmb check` green against it); the staging deploy steps are
written and, if the owner ran them, staging answers through the tunnel behind Access; CI green.
Then: progress, CHANGELOG, decisions, the S2 result lines in docs/next-session.md, commit as Arumi Studios (no AI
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
- Platform page `/referensi` (central hosts) is gated by the stand-in `Http\Middleware\EnsurePlatformAdmin` (404
  until a `platform` guard signs in): R5 or the next stage swaps it for the platform middleware and permission.
- Tooling: module `Data` classes and `Enums` are in `composer types`; `composer test:slow` (group `slow`, own CI step).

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
  `sentry/sentry-laravel` SDK with D-198's scrubbing and `POST /errors`, and fix the central `GET /` 500 (missing
  Vite entry in `welcome.blade.php`).
- Waiting on the owner: S1 pre-flight, then `docs/deployment.md` §4 (first staging deploy with demo schools and the
  reference data (`spmb reference`) behind Access). Open before go-live: separate migration-owner and runtime database roles (D-217); pgBackRest WAL to R2 in
  stage S4.
