# Next session

Paste the block below as the first message of a new session. Each session does one stage and replaces this
file with the prompt for the next stage before it ends (D-138).

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: overhaul 2 — shells and kits (docs/overhaul-plan.md section 4, row 2).

Base: stage 1 is in the PR from `claude/overhaul-1-foundation` into `react`. If it is merged, cut your branch from
`origin/react`; if it is still open, cut it from `origin/claude/overhaul-1-foundation`. Open the PR into `react`.

Read first: docs/overhaul-plan.md sections 1.2–1.6 and 3 (page inventory, blocks per page); D-070, D-081 (replaced),
D-109, D-137, D-140 (adapter API), D-141 (art inlined via CSS tokens); docs/development.md "React pages through
Inertia"; docs/coordination.md; resources/js (app.tsx, components/ui, lib, types), app/Libraries/Inertia,
tests/feature/InertiaAdapterTest.php; app/Libraries/Menu.php, app/Views/layouts/*.php (what the old shells show);
pro/shadcnstudio blocks for dashboard shell, navbar, footer, login and datatable (Radix variants).

Scope:
1. AdminLayout: shadcn studio sidebar from the `menu` shared prop (Hugeicons mapped from the Lucide names; add
   them to resources/icons.json), sheet on phones, header with breadcrumbs, user menu, theme (light default) and
   language; full width. Move App/Dashboard (/admin/baru) into it.
2. PublicLayout (navbar, footer, news ticker, popup, language switch, RTL) and AuthLayout; React login, 2FA step
   and password change on Inertia (keep Shield; old views may stay as fallback until their stage), error pages
   for Inertia visits (403/404/500).
3. Kits with Vitest tests: DataTable (server pagination/sort/filter: PHP params helper + React), Form kit
   (react-hook-form + zod + server `errors`), EmptyState + Art (inline SVG, D-141), StatusBadge, Toaster (flash),
   ConfirmDialog, FileDrop. New libraries MIT/ISC/BSD/Apache only, THIRD_PARTY_NOTICES.md updated.
4. SSR: resources/js/ssr.tsx, `spmb-ssr` image (node:24-alpine) + compose service, PHP SSR call with 1.5 s
   timeout and client fallback, public routes only; `/` placeholder server-rendered.
5. Up to 3 sub-agents (admin shell / public shell + SSR + Docker / kits), file lists without overlap; the
   coordinator does resources/icons.json, package.json, AuthGroups and docs first.

Done when: composer test, composer lint, npm run build, typecheck, lint:js and test:js are green; login →
dashboard works in React in Chromium (360 and 1280 px screenshots); `/` placeholder is server-rendered; kits have
Vitest tests; PR into `react` open; docs/progress.md updated; this file replaced with the prompt for stage 3
(schema). Then stop.
```
