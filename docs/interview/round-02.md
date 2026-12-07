# Interview — Round 2 (2026-12-07)

Source: the school's technical specification "Rancangan Sistem Informasi Penerimaan Murid Baru — SMP NU
Al Ma'ruf Kudus 2027/2028" (SRS, flowcharts, database design, acceptance criteria; file
`WEB_SPMB_2027_WAHYU_GPT.docx`). Summary in [project-brief.md](../project-brief.md#source-3--technical-specification-from-the-school-2026-12-07).

The document calls itself "final, based on user revisions" but marks many details as proposals or school
decisions. Its stack advice (Laravel, Filament) is explicitly optional ("Framework lain diperbolehkan"); its
ERD and table names are a reference, not a migration plan: the matching data already lives in our tables
(`applicants`, `waves`, `applicant_documents`, `test_*`), and we add tables only for what is missing.

## Gap analysis against the current system (`main`, 2026-12-07)

Legend: **Done** = built and matches · **Adjust** = built, needs a change · **Conflict** = contradicts a
recorded decision (needs an answer) · **New** = not built.

### Before wave 1 opens (the document's own priority: "Sebelum Gelombang 1 dibuka")

| # | School requirement (section) | Current system | Status |
| --- | --- | --- | --- |
| 1 | Pick class **Reguler / Tahfidz** before the form; class stored, filterable, change after registration needs a reason (4A) | No class concept | **New** (schema: `applicants.class_type`, `initial_class_code`) |
| 2 | Final confirmation: 1 tick (data correct) for Reguler, 2 ticks (+ ready to board, "siap mondok") for Tahfidz; button enabled only when ticked; server re-checks; ticks reset when data/class change; store statement text version + time (4A, `consent_records`) | One consent box (D-107), checked on the server; no version/time record | **Adjust** |
| 3 | Number **YYGCNNN**, 7 digits: year, initial wave, class code, 001–999; one counter per year for all classes, methods, waves; block at 999 (6, 12A) | Configurable format with `{YY}`, `{0000}`, `{ACAK}`; one counter per year (D-031, D-049) | **Adjust** (new tokens for wave number and class code; 999 limit) |
| 4 | **Only two digital uploads**: letter from SD/MI + recent photo, **inside the form** (step 4), required before the number is issued; PDF/JPG/PNG ≤ 5 MB letter, JPG/PNG ≤ 2 MB photo (4, 5) | Uploads happen *after* registration on the applicant page; defaults KK, Akta, Pas Foto, SK Aktif, Rapor/SKL (D-098) | **Conflict** (upload timing) + **Adjust** (defaults: switch off KK/Akta/Rapor as uploads) |
| 5 | Letter: download button + notice that either the SD/MI's own format or the school's format is accepted; no format choice, no format field (5) | Example file per document type, switchable (D-098) | **Done** (copy of the notice to add) |
| 6 | Physical documents (KK, akta, KTP ayah/ibu, KIA, certificates): handed in at school (assisted) or at re-registration (self); staff record receipt per document; received papers are not asked again (3, 5, 12B) | Document statuses are for uploads only | **New** (physical receipt per document: received at/by) |
| 7 | **No staff portal or staff login for registration**: officers help parents on the same public form; method "mandiri / dibantu di sekolah" is information only (1, 4, 12A) | Offline registration is a separate admin form (FR-REG-02, `created_by`); online/offline set by who submits | **Conflict** (see Q1) |
| 8 | Form fields: + RT/RW, postal code, child order, number of siblings, school type, NPSN, graduation year, achievements, WhatsApp owner, alternative number, parents' different address (4, 12A) | Most fields exist; missing RT/RW, postal code, child order, siblings, WA owner, alternative number, achievements | **Adjust** (fields as settings, D-037) |
| 9 | **Occupation, income and economic data NOT on the public form**: collected in the re-registration interview (1, 4, 9A) | Optional on the form by default (D-048); "Hanya diisi petugas" already possible per field | **Adjust** (settings: occupation/income → staff only) — see Q4 |
| 10 | Waves with **date + time** open/close (WIB), no overlap, status not open / active / closed / finished; announcement and re-registration dates per wave; "conditional test" flag for wave 3 (2, 12A) | Waves have dates only (`starts_on`, `ends_on`), quota modes (D-047), statuses derived | **Adjust** |
| 11 | Status check and card: individual access "verified"; security section: number + **OTP to the registered WhatsApp** "or an equivalent mechanism" (4, 13) | Number + birth date or private link (D-008, D-034, D-052) | **Done as "equivalent"** — see Q3 |
| 12 | Card: photo, NISN (maskable), school of origin, class, wave, test day/time/session/room, location, QR token, "bring this card"; wave 3 says the schedule will be announced (6) | Card has number, name, wave, school, method, schedule, QR, photo box (D-041, D-062) | **Adjust** (print the uploaded photo, class, masked NISN) |
| 13 | Save a draft safely; prevent double submit (4) | Double submit prevented; no draft | **New** (small: browser-side draft) |
| 14 | Academic years: create a new year, archive the old (2) | One setting `Pendaftaran.academicYear`; data kept per year | **Done** (archive view later) |

### Before the tests (20–21 March 2027)

| # | School requirement | Current system | Status |
| --- | --- | --- | --- |
| 15 | Sessions, rooms, capacity, instructions, automatic allocation in registration order, manual moves with reason (6, 7) | Module Tes (D-059…D-064) | **Done** |
| 16 | Attendance: not yet / present / absent / **finished**; reschedule keeps history (7) | Pending / present / absent / rescheduled + change log | **Done** ("finished" optional) |
| 17 | **Test components and scores**: configurable components (academic, literacy, numeracy, religion, Qur'an reading, interview, recommendation); score draft → approved → published; tests do not decide pass/fail (7, 12B) | Not built (D-111: score analysis after a separate interview) | **New** |
| 18 | **Announcements** with draft, approval and scheduled publication; general info public, personal result only after access check; wave 3 per group or individual (7) | Site news ticker and pages (D-103); no scheduled announcements, no results page | **New** |
| 19 | **WhatsApp notifications and broadcast** via an official provider (WhatsApp Business Platform): templates, recipients by wave/session/status/individual, queue, dedupe, retry, delivery log, webhook (7) | FR-PLT-09 "later" | **Conflict with the roadmap** — see Q5 |

### Before re-registration (from 23 March 2027)

| # | School requirement | Current system | Status |
| --- | --- | --- | --- |
| 20 | Re-registration: lookup by number/QR, statuses not yet / in progress / done / withdrew / cancelled, dispensation, PDF proof (no income on it) (9) | Planned as phase 4 (FR-DU-01) | **New** |
| 21 | **Parent interview** tab: occupation, income (amount or band, with "no income / unknown / not applicable" kept apart), education, dependants, guardian data; draft and resume; special permission to read (9A) | Occupation/income exist as applicant fields (D-048); no interview, no special permission | **New** |
| 22 | **Payments**: fee components, discounts/scholarships, invoices, instalments, receipts (PDF), cash/transfer, corrections with reason (no deletes), balance and status (unpaid / instalment / paid / overpaid / exempt) (10, 12C) | FR-PLT-10 "digital payment later" | **New** (bookkeeping, not a payment gateway) |
| 23 | **Equipment**: 10 default items (fabric, badge, belt, socks ×2, tie, cap, head band, koko shirt, school sarong), per-student checklist, extra items per student, sizes/variants, partial hand-over, returns/exchanges, stock with movements (10, 12D) | FR-SRG-01 status only (phase 4), FR-SRG-02 "later" | **New** |
| 24 | Separate statuses per area (registration, documents, test, result, re-registration, payment, equipment, administration, interview) (9) | Registration, document and test statuses exist | **Adjust** |
| 25 | Reports XLSX/PDF: per year, wave, class, method, SD/MI, region, gender; documents; attendance; results; re-registration; payments; equipment and stock (13) | Statistik (D-111) on screen; exports planned in phase 4 (FR-RPT-03) | **Adjust** |

### Roles and security

| # | School requirement | Current system | Status |
| --- | --- | --- | --- |
| 26 | Proposed accounts: Super Admin, Admin SPMB, Admin tes/verifikasi, **Bendahara**, **Admin perlengkapan**, **Pimpinan** (read only); one user may hold several (8) | Three roles only: Admin Sekolah, Panitia, Siswa (D-063); permissions are fine-grained | **Conflict** — see Q6 |
| 27 | 2FA for admins, server-side permission checks, private files, audit log, CSRF, rate limiting, QR without NIK, backups with restore test (13) | Built (D-006, D-014, D-015, D-023, D-036, D-079) | **Done** |
| 28 | Handover: source code and repository, school-owned super admin account, domain/hosting access (14) | Repository is proprietary to Arumi Studios (D-017); Super Admin is the developer's account (D-063) | **Conflict** — see Q7 |

## Questions for Arumi Studios

Highest impact first. Defaults are what we build if there is no answer.

| # | Question | Recommended default | Affects | Answer |
| --- | --- | --- | --- | --- |
| Q1 | The school wants **no separate staff form**: officers help on the public form and the parent picks "mandiri / dibantu di sekolah". Today offline registration is an admin form. | Keep both: the public form gets the method question (information only); the admin form stays for Panitia (quota bypass, D-047) but is no longer the main path | Registration flow, method field, quota rules, reports | — |
| Q2 | **Uploads inside the form** (letter + photo required before the number is issued) instead of after registration? | Yes: step "Berkas" before "Periksa dan kirim"; files held as a temporary draft until submit; other documents become paper-only (received by staff) | Registration form, Berkas module, document defaults | — |
| Q3 | Status check with **OTP to WhatsApp**, or keep number + birth date and the private link (D-034)? The document accepts "an equivalent mechanism". | Keep number + birth date and private link now; add OTP only once a WhatsApp provider is connected (Q5) | Applicant access, security | — |
| Q4 | Occupation and income **only in the re-registration interview**, visible only with a special permission? (Today optional on the form, D-048; Statistik uses them, D-111.) | Yes: switch both to "Hanya diisi petugas", store them in the interview, new permission `wawancara.view`; Statistik shows only aggregates | Form, D-048, Statistik, permissions | — |
| Q5 | **WhatsApp**: which provider (Meta WhatsApp Business Platform, or a local gateway such as Fonnte/Wablas), and who pays? Must it be ready before the March tests? | Start with "click to send" WhatsApp links (no provider, no cost) before wave 1; real broadcast with the provider the school pays for before the tests | Notifications module, costs, timeline | — |
| Q6 | **Roles**: the document proposes Bendahara, Admin perlengkapan and Pimpinan (read only) besides Admin/Panitia. Add them? | Add **Bendahara** (payments) and **Pimpinan** (read only); equipment stays with Panitia; keep D-063 otherwise | AuthGroups, guides, D-063 | — |
| Q7 | **Handover**: the document asks for the source code, repository and a school-owned Super Admin account. Our licence keeps the code with Arumi Studios (D-017). | School gets the admin account, domain/hosting access, backups and documentation; source code stays with Arumi Studios unless a separate agreement says otherwise | Contract, licence, D-017 | — |
| Q8 | **Scope and timeline**: payments, equipment/stock, test scores/announcements and the interview are large. Wave 1 opens around 1 January 2027 (about 3.5 weeks). Agree on this order? | (1) by 1 Jan: class choice, number YYGCNNN, uploads in the form, two-tick confirmation, wave times, physical document receipt; (2) by early March: scores, announcements, results page, WhatsApp; (3) by 23 March: re-registration, interview, payments, equipment | Roadmap, phases 4–5 | — |

## For the school committee (from the document's "Keputusan sekolah yang masih diperlukan")

- [ ] Exact dates and times of wave 1 (proposed 1 Jan–28 Feb 2027) and wave 3 (proposed 1 May–31 Jul 2027).
- [ ] Quota per class (Reguler / Tahfidz) and per wave; full = refuse or waiting list?
- [ ] Test sessions, rooms, capacity; test components and how results are used.
- [ ] Re-registration period and what counts as complete (documents, payment, interview, exceptions).
- [ ] Fees, instalments, discounts, dispensations; any difference between Reguler and Tahfidz.
- [ ] Equipment: quantities, sizes and packages for the 10 items; Tahfidz differences.
- [ ] Interview questions, income bands, education list.
- [ ] Letter template to download (already in the client pack, D-098 — confirm it is current).
- [ ] WhatsApp provider and official number; retention policy for applicant data.

## Outcomes

Asked again as a staged interview in chat on 2026-12-07 (user: not everything the school asks must be adopted).
Stages 1–4 took the recommended answer for every item; stage 5 changed course.

| Item | Answer | Decision |
| --- | --- | --- |
| Class choice | Adopt, class list in settings | D-115 |
| Final statements | Adopt, statements per class | D-116 |
| Number YYGCNNN | Adopt via new tokens | D-117 |
| Uploads in the form | Adopt as written | D-118 |
| Assisted registration | Public form is main, admin form stays as backup | D-119 |
| Paper documents | Adopt, receipt per document | D-118 |
| Extra fields | All four groups | D-120 |
| Waves | Adopt all | D-121 |
| Applicant access | Keep, OTP later | D-122 |
| Test scores | Adopt | D-123 |
| Announcements and results | Adopt | D-124 |
| WhatsApp | Links now, sending module before the tests | D-125 |
| Interview and economic data | Adopt | D-126 |
| Re-registration | Adopt | D-127 |
| Payments | Adopt | D-128 |
| Equipment | Checklist + stock | D-129 |
| Roles | Add Bendahara, Pimpinan, Petugas Perlengkapan, Petugas Tes | D-130 |
| Handover | Nothing technical for the school; everything through the developer | D-131 |
| Data model / stack | Move the frontend to React (shadcn studio, Hugeicons; licences held by the developer); total overhaul allowed | D-132, round 3 |
| Build order | Everything before wave 1 | D-134 |

Q1–Q8 above are answered by these rows (Q1 → D-119, Q2 → D-118, Q3 → D-122, Q4 → D-126, Q5 → D-125,
Q6 → D-130, Q7 → D-131, Q8 → D-134).
