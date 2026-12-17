# Next session

The next wave runs **two coordinator sessions in parallel**: stage 16 (payments) and stage 17 (equipment). Start
both only after stages 14 (WhatsApp, `claude/overhaul-14-whatsapp`) and 15 (re-registration,
`claude/overhaul-15-daftar-ulang`, PR #85) are both merged into `react`. Paste one block into each new session
(D-138: each session does its own stage and stops). Stage 16 writes the stage 18 prompt into this file.

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja. You are the coordinator of this stage (D-114).

Stage: overhaul 16 — payments (docs/overhaul-plan.md section 4, row 16; schema 2.6; D-128).

Base: `origin/react` with stages 14 and 15 merged (ask the user if either PR is still open). Work on
`claude/overhaul-16-pembayaran`; push after the first commit and open the PR into `react` (not `main`) right away.
Never merge it. Leave Codex art PRs (`art/codex-*`) alone.

PARALLEL RUN: stage 17 (equipment, `claude/overhaul-17-perlengkapan`) runs at the same time into `react`.
- Decisions: you own D-164…D-167 only (17 owns D-168…D-170). Migrations: `2026-12-18-16xxxx` only (17: `-17xxxx`).
- You are the only one of the two that edits `app/Config/AuthGroups.php` (`pembayaran.*` and `laporan.keuangan`
  exist; Bendahara role per D-130). If 17 needs a permission change it asks in its PR; add it for both.
- Shared files (progress.md, CHANGELOG.md, decisions.md, `app/Libraries/Menu.php` GROUP_ORDER, menu configs, shared
  language files, `app/Controllers/Admin/Dashboard.php`, the registration detail tabs, the status page areas):
  add only your own lines. Before the final push: `git fetch origin react && git merge --no-edit origin/react`,
  keep both stages' lines, rerun `composer test`, push.
- Re-registration workspace extension point (stage 15, D-160): replace the `pembayaran` PlaceholderTab in
  `app/Modules/DaftarUlang/Config/WorkspaceTabs.php` with your `PaymentTab` (implements
  `Modules\DaftarUlang\Libraries\WorkspaceTab`: key/component/label/order 40/visible/status/props/blockers) and add
  `pembayaran: PaymentTab` to `app/Modules/DaftarUlang/Pages/workspace/registry.tsx` (props type
  `WorkspaceTabProps` from `tab-types.ts`). `blockers()` implements D-127's setting "re-registration may be sudah
  while instalments are open"; the proof PDF and the Data Daftar Ulang list pick up your status automatically.
  The registration detail's "Pembayaran" tab (LATER_TABS in Pendaftaran `Controllers/Admin/Pendaftar.php`) is yours.

Read first: docs/overhaul-plan.md 2.6, 3.2 (Pembayaran) and 6; D-126 (income never on receipts), D-127, D-128,
D-130, D-160…D-163 in docs/decisions.md; docs/data-dictionary.md section 6; docs/modules/daftar-ulang.md;
docs/coordination.md; tests/e2e/README.md.

Scope (coordinator first: migrations, module skeleton `Pembayaran`, permissions, menu, language keys; then 3
sub-agents per D-114): fee components per year (per class optional), discounts/scholarships, one invoice per
registration with snapshot lines (changing a fee never changes invoices), instalment plan with due dates, payments
(cash/transfer, reference, optional proof upload outside public/, officer, verification, idempotency key) with a
receipt PDF each, corrections/refunds as separate entries with reason and approval (never deletes), balance status
belum_bayar/cicilan/lunas/lebih_bayar/bebas_biaya via RegistrationStatus, money in DECIMAL (tests for the math),
lists + XLSX export, dashboard block for Bendahara, guides (Bendahara, Admin Sekolah, Panitia), one line for parents.
Agents: a1 fees + discounts + invoices + instalments; a2 payments + receipt PDF + corrections/refunds with approval;
a3 workspace tab + lists/export + dashboard + guides + Playwright e2e (workspace → invoice → payment → receipt, 1280
and 360 px).

Done when: composer test, composer lint, npm run build, typecheck, lint:js, test:js and the new e2e green; docs,
CHANGELOG.md, decisions and your progress.md section updated; this file replaced with the prompt for stage 18
(reports and release candidate); PR into `react` open with CI waited on (`scripts/ci-wait.sh`). Then stop.
```

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja. You are the coordinator of this stage (D-114).

Stage: overhaul 17 — equipment (docs/overhaul-plan.md section 4, row 17; schema 2.7; D-129).

Base: `origin/react` with stages 14 and 15 merged (ask the user if either PR is still open). Work on
`claude/overhaul-17-perlengkapan`; push after the first commit and open the PR into `react` (not `main`) right away.
Never merge it. Leave Codex art PRs (`art/codex-*`) alone.

PARALLEL RUN: stage 16 (payments, `claude/overhaul-16-pembayaran`) runs at the same time into `react`.
- Decisions: you own D-168…D-170 only (16 owns D-164…D-167). Migrations: `2026-12-18-17xxxx` only (16: `-16xxxx`).
- Do NOT edit `app/Config/AuthGroups.php` (stage 16 owns it). `perlengkapan.view/serahkan/stok/atur` already exist
  (Petugas Perlengkapan and Panitia per D-130); if you need a change, say so in your PR for stage 16 to add.
- Shared files (progress.md, CHANGELOG.md, decisions.md, `app/Libraries/Menu.php` GROUP_ORDER, menu configs, shared
  language files, `app/Controllers/Admin/Dashboard.php`, the registration detail tabs, the status page areas):
  add only your own lines. Do not write docs/next-session.md (stage 16 writes it). Before the final push:
  `git fetch origin react && git merge --no-edit origin/react`, keep both stages' lines, rerun `composer test`, push.
- Re-registration workspace extension point (stage 15, D-160): replace the `perlengkapan` PlaceholderTab in
  `app/Modules/DaftarUlang/Config/WorkspaceTabs.php` with your `EquipmentTab` (implements
  `Modules\DaftarUlang\Libraries\WorkspaceTab`, order 50; visible with `perlengkapan.serahkan` or `.view`) and add
  `perlengkapan: EquipmentTab` to `app/Modules/DaftarUlang/Pages/workspace/registry.tsx`. Equipment never blocks
  "sudah" unless the school asks (return [] from blockers). The registration detail's "Perlengkapan" tab is yours.

Read first: docs/overhaul-plan.md 2.7, 3.2 (Perlengkapan) and 6; D-127, D-129, D-130, D-160…D-163 in
docs/decisions.md; docs/data-dictionary.md section 7; docs/modules/daftar-ulang.md; docs/coordination.md;
tests/e2e/README.md.

Scope (coordinator first: migrations, module skeleton `Perlengkapan`, menu, language keys, the first client's ten
default items seeded; then 2 sub-agents per D-114): items and variants (sizes) in settings, packages per year (per
class optional), entitlements per student with extra items, hand-overs and returns as movements (partial shows
"Sebagian"), stock in/out/correction in one transaction with the hand-over and never negative (test with concurrent
hand-overs), equipment_status via RegistrationStatus, receipt and "belum terima" lists with XLSX export, dashboard
block for Petugas Perlengkapan, guides (Petugas Perlengkapan, Panitia, Admin Sekolah).
Agents: a1 items/variants/packages/stock; a2 entitlements + hand-over/returns + workspace tab + lists + guides +
Playwright e2e (workspace → hand over partially → return → stock, 1280 and 360 px).

Done when: composer test, composer lint, npm run build, typecheck, lint:js, test:js and the new e2e green; docs,
CHANGELOG.md, decisions and your progress.md section updated; PR into `react` open with CI waited on
(`scripts/ci-wait.sh`). Then stop.
```
