# Project Brief

## Source 1 — "Rancangan Website" (SMP NU Al Ma'ruf Kudus, AY 2027/2028)

Received 2026-11-17. A short guide to the system flow for the school committee
and the developer (not a formal proposal). Summary in English:

### 1. End-to-end flow

Online / offline registration → one database with a unique registration number
→ registration card (PDF / print) → placement test scheduling → test attendance
confirmation → re-registration (*daftar ulang*) + uniform administration →
committee dashboard and reports.

### 2. Two entry points, one system

| Online (applicant / parent) | Offline (school officer) |
| --- | --- |
| Opens the website, chooses *Daftar Online* | Applicant comes to school with documents |
| Fills identity, parents, previous school, contacts | Officer interviews and fills the same form |
| Uploads required documents | Officer checks physical documents, may scan them |
| Submits, keeps the number, downloads the card | Officer saves and prints the card |
| Method recorded automatically: ONLINE | Method recorded automatically: OFFLINE |

The sequence number is shared across all applicants (online 0001, next offline
0002). The method is a data column, not a separate database.

### 3. Identity, waves, card

- **Registration number**: e.g. `PMB-2027-0001`; unique, automatic, never changes, never reused.
- **Waves**: 1, 2, 3 by date ranges set by the school; admin can change the dates.
- **Card** contains: number, name, wave, previous school, method, test status/schedule, verification QR.
- Card is used at the placement test and at re-registration / uniform purchase.
- Card can be reprinted without creating new data or a new number.
- If no schedule exists yet the card can still be generated; the latest version shows the schedule once set.

### 4. Placement test

Admin sets day, time, room and quota. The system orders eligible applicants by
registration number (online and offline treated equally), e.g. quota 50/day:
day 1 = 0001–0050, day 2 = 0051–0100, and so on. Real dates follow an admin
calendar (holidays can be excluded). Officers scan the card or search the number
and set status: *Belum Tes / Hadir / Tidak Hadir / Dijadwalkan Ulang*. Schedule
changes must be logged.

### 5. Re-registration and uniform

Applicant brings the card → officer scans QR or searches → system shows data and
test status → officer processes re-registration → status saved with date and
officer name.

- Re-registration status: *Belum daftar ulang / Sedang diproses (optional) / Sudah daftar ulang*
- Uniform status (separate): *Belum diproses / Dalam proses / Sudah ambil seragam*

Kept separate so the committee can see who re-registered but has not finished uniform administration.

### 6. Site structure

| Public website | Committee / admin panel |
| --- | --- |
| Home, profile, requirements, wave schedule | Summary dashboard |
| Online registration | Add offline applicant |
| Status check and data correction | Applicant data + document verification |
| Download / print card | Waves, dates and test quotas |
| Test and re-registration announcements | Test attendance + rescheduling |
| Contact / help | Re-registration + uniform + reports |

### 7. Dashboard

Stats: total applicants, online vs offline, per wave, documents complete/incomplete,
tested/not tested/absent, re-registered or not, uniform status.
Filters and downloads: method, wave, date, previous SD/MI, status; export
Excel/CSV/PDF; list of applicants to contact. Totals must never double count.

### 8. Minimum data and technical controls

| Core data | Safeguards |
| --- | --- |
| Student identity + parents/guardian | Detect potential duplicate NISN/NIK |
| Registration method + wave | Separate access: registration, test, re-registration, admin |
| Documents + verification status | Documents never publicly accessible; HTTPS |
| Test schedule + attendance | Audit log: who changed what and when |
| Re-registration + uniform | Regular backup and restore |
| Officer accounts and configuration | QR uses a secure token, never raw NIK |

### 9. Build order

Must-have first: online/offline registration in one database; upload/verification
and PDF card; unique numbering and waves; test scheduling and attendance;
re-registration, reports and access rights.
Later: automatic WhatsApp notifications, uniform stock and packages, digital
payment (if needed), previous-school / trend analysis, integration with other school systems.

### 10. Decisions pending from the committee

- Exact dates of each wave; whether tests run per wave.
- Required documents and rules for documents submitted later.
- Daily quota, dates, sessions and rooms for tests.
- Whether the card is printable immediately or only after initial verification.
- Re-registration period and completion requirements.
- Whether uniform size/package/transaction details are needed.
- Domain, hosting, technology PIC, backup procedure.

**Goal**: one website that tracks every applicant from registration → card → test →
re-registration, with reports that always distinguish ONLINE and OFFLINE origin.

## Source 2 — Arumi Studios product requirements (2026-11-17)

Additional requirements from the developer: white label, modular, configurable;
roles from super admin and school admin down; PDF and XLSX export/import;
full-width responsive admin dashboard; optional Google Authenticator 2FA for
dashboard users; image resizing; light visitor analytics; modern interactive chat;
friendly breadcrumbs; Indonesian guide pages per role; non-technical language
except for super admin; public SD data for Central Java to normalise school names.
Details in [requirements.md](requirements.md).

## Source 3 — Technical specification from the school (2026-12-07)

"Rancangan Sistem Informasi Penerimaan Murid Baru — SMP NU Al Ma'ruf Kudus, TP 2027/2028" (SRS, flowcharts,
database design, acceptance criteria). Gap analysis and open questions: [interview/round-02.md](interview/round-02.md).

- **Principles**: two interfaces (public site, admin site), two methods (self or assisted at school), one public
  form without any staff login, one database for identity, tests, documents, payments and equipment.
- **Classes**: the applicant picks Kelas Reguler or Kelas Tahfidz before the form. Final confirmation: one tick
  (data correct) for Reguler, two for Tahfidz (also "ready and willing to board"); the server checks the ticks;
  statement text, version and time are stored.
- **Number**: 7 digits `YYGCNNN` (year, initial wave, class code 1 Reguler / 2 Tahfidz, sequence 001–999); one
  counter per admission year for all classes, methods and waves; never reused; fixed when data change.
- **Waves 2027**: 1 = January–February (test 20–21 March, announcement 23 March); 2 = 24 March–30 April (test 2 May,
  announcement 4 May); 3 = May–July (test and announcement conditional; temporary card without a schedule).
  Open/close with date and time (WIB), no overlap.
- **Form** (5 steps): class and identity, previous school, parents/guardian (main WhatsApp number and its owner
  required), documents, confirmation. Occupation, income and other economic data are not asked on the form.
- **Documents**: only two uploads, the letter from the SD/MI (school's own format or SMP NU Al Ma'ruf's
  downloadable format, no format choice) and a recent photo. KK, birth certificate, parents' ID cards, child ID
  card and certificates are handed in on paper: at registration when assisted, at re-registration when self-
  registered; staff record receipt and never ask again.
- **Tests**: sessions, rooms, quotas, automatic allocation, attendance; configurable components with scores
  (draft → approved → published); results do not decide admission on their own. Personal results only after an
  access check.
- **WhatsApp**: official provider; messages on registration, schedule changes, results, re-registration,
  payments, equipment, completion; recipient filters, queue, retry, delivery log. A failed message never blocks
  registration.
- **Re-registration**: lookup by number or QR, physical documents, a short parent interview (occupation, income
  as amount or band, education, dependants; restricted access), payment, equipment hand-over, PDF proof.
  Statuses are kept separately per area.
- **Payments**: fee components, discounts, invoices, instalments, receipts, corrections with reason, balances;
  no official amounts in the document.
- **Equipment**: ten default items (uniform fabric, badge, belt, white and black socks, tie, cap, head band, koko
  shirt, school sarong), per-student checklist and extra items, sizes, partial hand-over, returns, stock.
- **Roles proposed**: Super Admin, Admin SPMB, test/verification admin, Bendahara, equipment admin, Pimpinan
  (read only).
- **Handover requested**: source code and repository, migrations and ERD, API documentation, admin guide,
  templates, school-owned super admin account, domain/hosting access, backups, UAT results.
- Stack advice (Laravel/Filament) is optional; other frameworks are allowed.
