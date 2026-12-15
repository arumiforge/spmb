# Next session

Paste the block below as the first message of a new session. Each session does one stage and replaces this
file with the prompt for the next stage before it ends (D-138).

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: overhaul 13 — announcements and results (docs/overhaul-plan.md section 4, row 13; schema 2.4).

Base: stage 12 is PR #81 into `react`; cut your branch from `origin/react` once it is merged (if it is still open,
ask the user before starting). Push after the first commit and open the PR into `react` right away. Check the open
PR list once at the start. If the owner has not yet reported the stage 11 server steps (`docs/progress.md`,
Blockers), ask once and record the answer.

Read first: docs/overhaul-plan.md 2.4, 2.10, 4 (row 13) and 6; D-123, D-124, D-130, D-149, D-153, D-154, D-155 in
docs/decisions.md; docs/data-dictionary.md (announcements, admission_results, registrations.result_status);
docs/modules/tes-nilai.md (PublishedScores, test_summaries); app/Modules/Pendaftaran/Controllers/CekStatus.php
(`result` area, still "later"); docs/coordination.md; tests/e2e/README.md.

Scope (coordinator: migrations with timestamps, permissions in AuthGroups (pengumuman.kelola, pengumuman.setujui
exist), menu, shared language keys, the `spmb tasks` hook first; 2 sub-agents per D-114):
1. Announcements per academic year and optional wave: kind general/result, title and body in ID (EN/AR optional),
   draft → approved → published with a publish time; who writes and who approves per D-130. Public `/pengumuman`
   (list + detail, SSR, three languages, only published and due ones); scheduled publish via `spmb tasks` (cron,
   D-153) and a spark command; audit log.
2. Results per applicant (admission_results): outcome labels from settings, class placed in, note; decide one by
   one or in bulk from a filter (wave, class, session, score summary from test_summaries); a result announcement
   with an audience (wave 3 per group or per applicant, D-124). registrations.result_status follows.
3. Applicant side: the status page `result` area shows the applicant's own result only after the access check and
   from the publish time of its announcement; drafts and future announcements never leak (tests on every route:
   /pengumuman, /cek-status/data, private link, card, /kartu/<token>, sitemap/SEO).
4. Guides (Admin Sekolah, Panitia if allowed, applicants in three languages) in Indonesian per spmb-copy.
Agents: a1 announcements (admin + public pages + schedule); a2 results (decide, bulk, audience, status page +
guards). Playwright: write → approve → scheduled publish → public page, and decide → publish → status page, at
1280 and 360 px.

Done when: composer test, composer lint, npm run build, typecheck, lint:js, test:js and the new e2e file green;
docs, CHANGELOG.md and decisions updated; this file replaced with the prompt for stage 14 (WhatsApp sending).
```
