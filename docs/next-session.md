# Next session

Paste the block below as the first message of a new session. Each session does one stage and replaces this
file with the prompt for the next stage before it ends (D-138).

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: overhaul 7 — public site (docs/overhaul-plan.md section 4, row 7; section 3.1 rows `/`, `/persyaratan`,
`/jadwal`, `/tanya-jawab`, `/panduan`, `/panduan/<halaman>` and the Asisten widget).

Base: stage 6 is PR #74 (`claude/overhaul-6-cek-status` → `react`). If it is merged, cut your branch from
`origin/react`; if it is still open, cut it from `origin/claude/overhaul-6-cek-status`. Push after the first
commit and open the PR into `react` right away. Check the open PR list once at the start.

Read first: docs/overhaul-plan.md sections 1.2–1.6, 3.1 and section 4 row 7; D-089…D-111 (public site, ticker,
popup, footer links, languages D-109), D-121, D-139, D-142 (SSR), D-146…D-148 in docs/decisions.md;
docs/coordination.md; docs/modules/situs.md, panduan.md, asisten.md; the public shell from stage 2
(`resources/js/layouts/PublicLayout.tsx`, `components/public/*`, `/baru` SSR page that moves to `/` now); stage 5
and 6 pages as the pattern (`Pendaftaran/Pages/Daftar.tsx`, `CekStatus*.tsx`, `PublicCrumbs`); the old PHP views
for reference (`app/Modules/Situs/Views`, `app/Views/home*`); tests/e2e (`register.mjs`, `npm run test:e2e`); the
`spmb-ui`, `spmb-copy`, `bahasa-indonesia-plain` skills.

Scope (coordinator first: routes, props contracts, language keys ID/EN/AR; up to 3 sub-agents per the plan:
home / info pages + guides / Asisten widget + language and RTL pass):
1. `/` in React with SSR (hero, steps, wave timeline, requirements and FAQ teasers, map + contact, news ticker,
   popup); delete `/baru` and the old home with its tests.
2. `/persyaratan`, `/jadwal` (wave status, test and announcement dates; "akan diinformasikan", D-121),
   `/tanya-jawab` with search, `/panduan` and `/panduan/<halaman>` with search (three languages, RTL for Arabic).
3. Asisten widget on public pages; SEO meta (title, description, canonical, hreflang) and a share image.
4. Tests: feature tests per page (Inertia component + props), Vitest for page logic, a Playwright check that every
   public page renders server-side (`data-server-rendered`) in ID/EN/AR at 390 and 1280 px.

Done when: all public pages are SSR; Lighthouse mobile ≥ 85 on `/` and `/daftar` (or the measured score is
reported); composer test, composer lint, npm run build, typecheck, lint:js, test:js and test:e2e green; docs
(CHANGELOG.md, decisions, guides, module docs) updated; PR into `react` open; docs/progress.md updated; this file
replaced with the prompt for stage 8 (admin registrations). Tell the user to run
`spmb deploy staging origin/react` afterwards. Then stop.
```
