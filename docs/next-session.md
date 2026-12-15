# Next session

Paste the block below as the first message of a new session. Each session does one stage and replaces this
file with the prompt for the next stage before it ends (D-138).

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: overhaul 14 — WhatsApp sending (docs/overhaul-plan.md section 4, row 14; schema 2.8).

Base: stage 13 is PR #82 into `react`; cut your branch from `origin/react` once it is merged (if it is still open,
ask the user before starting). Push after the first commit and open the PR into `react` right away. Check the open
PR list once at the start (Codex art PRs `art/codex-*` into `react` may be open: review them only if the user asks).

Ask the user once at the start, and record the answer as a decision: which WhatsApp provider the school will use
(Meta WhatsApp Business Platform, or a local gateway such as Fonnte or Wablas; round 2 Q5 is still open) and whether
an account and number exist. Without an answer: build the provider-neutral module with the fake driver and the
ready-message fallback of D-125 step 1 / D-139, and leave the real driver for when the owner names one.

Read first: docs/overhaul-plan.md 2.8, 4 (row 14) and 6; D-125, D-126 (income never in WhatsApp), D-130, D-139,
D-153 (`spmb tasks`), D-156 (ResultPublisher hook) in docs/decisions.md; docs/data-dictionary.md section 8
(notification_templates, notifications, notification_events); app/Modules/Asisten (encrypted provider keys in
settings, connection pattern); app/Modules/Pengumuman/Services/ResultPublisher.php; the WhatsApp buttons of stage 8
(Pendaftar list/detail); docs/coordination.md; tests/e2e/README.md.

Scope (coordinator: migrations with timestamps, module skeleton, permissions `pesan.kirim` / `pesan.atur` (exist in
AuthGroups), menu, shared language keys, the `spmb tasks` hook for the queue worker first; 2 sub-agents per D-114):
1. Module (name it per spmb-module, e.g. Pesan): templates with `{nama}`-style placeholders (white label, "Halo
   Bapak/Ibu" without a religious greeting), provider settings with encrypted keys, a driver interface with a fake
   driver (tests, demo) and the real one if named; queue + worker (`spmb tasks` and a spark command), dedupe key,
   retries with backoff, delivery log, provider webhook (signed/verified) into notification_events.
2. Sending: recipients by wave, session, class, status, result outcome or picked children, preview with count and
   one rendered example, send now or at a time; hooks for "registration received" and "result published"
   (ResultPublisher) that queue messages only when a template is active. A failed message never undoes a
   registration or publication (D-125). Without a provider the screens offer the ready-message buttons instead.
3. Delivery log per message and per registration (detail page tab if small), retry a failed one; income and other
   D-126 data can never be placeholders.
4. Guides (Admin Sekolah, Panitia for `pesan.kirim`) in Indonesian per spmb-copy.
Agents: a1 templates + settings + driver interface + fake/real driver + webhook; a2 recipients + queue/worker +
send screens + log + hooks. Playwright: template → recipients → preview → send via the fake driver → log, at 1280
and 360 px.

Done when: composer test, composer lint, npm run build, typecheck, lint:js, test:js and the new e2e file green;
docs, CHANGELOG.md and decisions updated; this file replaced with the prompt for stage 15 (re-registration and
interview).
```
