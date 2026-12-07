# Next session

Paste the block below as the first message of a new session. Each session does one stage and replaces this
file with the prompt for the next stage before it ends (D-138).

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: overhaul 1 — foundation (docs/overhaul-plan.md section 4, row 1).

Base: the integration branch `react`. If it does not exist yet, create it from `origin/main` (after the stage 0
PR from `pw/confident-bardeen-1rt2td` is merged; if still open, from that branch) — ask the user once for
permission to push `react`, or ask them to create it. Do the work on the branch this session was given (cut from
`react`) and open the PR into `react`, not `main`.

Read first: docs/overhaul-plan.md sections 1 (architecture), 1.2 (adapter), 1.3 (source layout), 1.6 (tests),
5.1 (style guide outline); D-132, D-136, D-137; docs/coordination.md; ai/style-guide.md and ai/README.md;
pro/shadcnstudio/ss-components/src/registry/radix and pro/hugeicons/Rounded/Stroke (folder layout only).

Scope:
1. Toolchain: Vite + React 19 + TypeScript strict + @tailwindcss/vite + shadcn base primitives copied from
   pro/ (Radix variants) into resources/js/components/ui; ESLint/Prettier; Vitest + RTL; npm scripts build,
   typecheck, lint:js, test:js. Keep the old Tailwind/esbuild build working side by side (old views still live).
2. Inertia adapter in app/Libraries/Inertia (render, closures/optional/always props, partial reloads, version
   409, 303 filter, errors + flash, shared props, lang namespaces, CSRF cookie/header) + root view
   app/Views/inertia.php + Vite manifest helper + tests/_support/InertiaAssertions.php, with full PHPUnit tests.
3. Hugeicons compiler: scripts/icons.mjs reads pro/hugeicons by resources/icons.json, writes
   resources/js/icons/icons.generated.tsx (committed) + <Icon>; keep the Lucide PHP icons until the switch.
4. One page through Inertia: `App/Dashboard` placeholder at a temporary route (e.g. /admin/baru) behind login.
5. CI frontend job: npm ci, typecheck, lint:js, test:js, build. THIRD_PARTY_NOTICES.md for the new packages.
6. One sub-agent (ai/ only): rewrite ai/style-guide.md for isometric art (plan 5.1), mark briefs 001–079
   superseded, write the new briefs 100–185 (plan 5.2) and the queue in ai/README.md (coordinator edits
   ai/README.md from the agent's report; it is a shared file).

Done when: composer test, composer lint, npm run build, typecheck and test:js are green; the placeholder page
renders via Inertia (HTML first visit, JSON with X-Inertia); PR into `react` open; docs/progress.md updated;
this file replaced with the prompt for stage 2 (shells and kits). Then stop.
```
