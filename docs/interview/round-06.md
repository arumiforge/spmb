# Interview — Round 6 (2026-12-18)

Focus: which ideas of the previous system (`react` branch and old session branches) are reused in the rewrite where
`docs/rewrite-plan.md` and D-171 ("parity with `react` first") leave room. Checked before asking: every unique commit
of the old session branches `igi/gifted-davinci-j917i9`, `igi/dreamy-babbage-f2pzav`, `pw/eager-archimedes-s119yf`
and `art/codex-20261125-tombol-seni` is already in `react` in squashed form (server page, setup checklist, folding
cards, ticker/popup/footer, three languages, region list, Statistik, Tanya Asisten, art buttons) and recorded as
D-100…D-112. Recorded as D-203…D-205.

## Questions

| # | Question | Options (recommended first) | Affects |
| --- | --- | --- | --- |
| R6-1 | Old session branches whose content is already in `react` | a) delete now · b) keep until R20 with `react` | repository only |
| R6-2 | "Kondisi server" page (school Super Admin, D-112): the school no longer owns the server | a) Platform Admin only (central panel, R7); schools see nothing technical · b) drop · c) keep per school | R7, Pengaturan |
| R6-3 | Setup checklist on the school dashboard | a) keep for the school's Super Admin, items from settings/preset (R8), plus a provisioning checklist in the central panel (R7) · b) drop | R7, R8, R13 |
| R6-4 | Codex art was made for the first school (green, local motifs, regional Asisten picture) | a) neutral default art for every school, colours from brand tokens (D-141); school-specific pictures only as preset assets · b) same art for all, no variants | R3, R8, presets |
| R6-5 | UI patterns: folding cards, one column with "Isi halaman" rail (D-100, D-102), stepper and timeline (D-107, D-108) | a) carry over unchanged into the R3 kits · b) redesign on shadcn studio defaults | R3, spmb-ui |
| R6-6 | Guides (`/panduan`) and e2e scenarios of `react` | a) keep texts as the base; school names and numbers become variables · b) rewrite from scratch | R10…R20 |
| R6-7 | Demo applicant "Contoh Lengkap" and demo data (D-108) | a) keep in the `demo` preset · b) new demo data | presets, S2 |
| R6-8 | Any feature of the previous system to drop instead of rebuilding | a) none: rebuild everything per D-171 · b) name the features | stage table §13 |

## Answers (owner, 2026-12-18)

The owner took every recommended option (a).

| # | Answer | Decision |
| --- | --- | --- |
| R6-1 | Delete the old session branches now (owner, by hand: the session proxy refuses branch deletion) | D-205 |
| R6-2 | "Kondisi server" for Platform Admin only, in the central panel (R7) | D-203 |
| R6-3 | Setup checklist kept for the school's Super Admin (R8) plus a provisioning checklist in the central panel (R7) | D-203 |
| R6-4 | Neutral default art with brand-token colours; school-specific art only as preset assets | D-204 |
| R6-5 | Folding cards, "Isi halaman" rail, stepper and timeline carried over unchanged (R3) | D-204 |
| R6-6 | Guides and e2e scenarios kept as the base, school values from settings | D-205 |
| R6-7 | Demo data including "Contoh Lengkap" in the `demo` preset | D-205 |
| R6-8 | No feature dropped | D-205 |
