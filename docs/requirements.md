# Requirements

Status markers: **[confirmed]** agreed with the client · **[proposed]** recommended
default awaiting confirmation (see `interview/`) · **[later]** post-launch.

IDs are stable; reference them in commits, PRs and tests (`FR-REG-03`).

## 1. Roles

| Role | Who | Main capabilities | Language level |
| --- | --- | --- | --- |
| Super Admin | Arumi Studios | Everything: modules on/off, white-label, system settings, backups, logs, users of all roles | Technical allowed |
| Admin Sekolah | School IT/operator | Everything for the school: identity, waves, test schedule, documents list, uniform settings, users (except super admin), all data and reports **[confirmed, D-051]** | Non-technical |
| Panitia | School committee (one role for all committee work) | Offline applicants, data edits, document checks, cards, test attendance and moving a test seat, re-registration, uniform pickup, replies to parents' messages; no settings **[confirmed, D-051, D-063]** | Non-technical |
| Bendahara | School treasurer | Fee components, invoices, payments, receipts, corrections, finance reports **[confirmed, D-130]** | Non-technical |
| Pimpinan | Head of school, foundation | Dashboard, Statistik and reports, read only **[confirmed, D-130]** | Non-technical |
| Petugas Perlengkapan | Equipment staff | Equipment hand-over, returns, stock **[confirmed, D-130]** | Non-technical |
| Petugas Tes | Test staff | Test attendance and score entry **[confirmed, D-130]** | Non-technical |
| Siswa — Calon Murid / Orang Tua ("akun siswa") | Public, used by parents | Register online, check status, correct data, download card, send messages/criticism/suggestions — no password: registration number + birth date or private link **[confirmed, D-008, D-052]** | Non-technical |

Roles (D-130, replaces D-063): Admin Sekolah, Panitia, Bendahara, Pimpinan, Petugas Perlengkapan, Petugas Tes and Siswa;
Super Admin is the developer's technical account and the school gets no technical access (D-131). Reading or
changing the re-registration interview needs a separate per-user permission (D-126).
Access is permission-based (`Config\AuthGroups`, D-014). Admin Sekolah assigns roles and
extra per-user permissions; changing a role's permission set is a configuration change
(Super Admin only for system permissions). One user may hold several roles.

## 2. Functional requirements

### Registration (REG)
- FR-REG-01 Online registration form: identity, parents/guardian, previous school, contacts, documents. [confirmed] **[built in phase 2]**
- FR-REG-02 Offline registration by an officer using the same form; method recorded automatically. [confirmed] **[built in phase 2]**
- FR-REG-03 (wave and class tokens, first client `YYGCNNN`, 999 limit: D-117) One shared sequence and number format (default `PMB-{YEAR}-{0000}`, configurable); unique, immutable, never reused. [confirmed] **[built in phase 2]**
- FR-REG-04 Wave assigned from the registration date; waves and dates configurable. [confirmed] **[built in phase 2]**
- FR-REG-05 Duplicate warning on NIK/NISN (and similar name + birth date). [confirmed] **[built in phase 2]**
- FR-REG-06 Previous school chosen from a normalised list (public SD/MI data, Central Java first) with a fallback "other school" entry that admins can map later. [confirmed] **[built in phase 2; national SD/MI list ships as default data (D-058); CSV/XLSX/JSON import works]**
- FR-REG-08 Class chosen before the form (first client: Reguler, Tahfidz); class list per installation; class change after registration needs a reason. [confirmed, D-115]
- FR-REG-09 Final statements per class (data correct for all; Tahfidz also ready to board), checked in the browser and on the server, stored with text, version and time. [confirmed, D-116]
- FR-REG-10 Method question on the public form (mandiri / dibantu di sekolah), information only; the dashboard form stays as a backup. [confirmed, D-119]
- FR-REG-11 Extra fields: RT/RW, postal code, child order, siblings, WhatsApp owner, alternative number, achievements. [confirmed, D-120]
- FR-REG-12 Waves open and close at a date and time (WIB), no overlap, derived status, announcement and re-registration dates, "schedule to be announced" flag. [confirmed, D-121]
- FR-REG-07 Public status check and data correction **[proposed: number + date of birth, no account]**. **[built in phase 2: D-008, D-034]**

### Documents (DOC)
- FR-DOC-01 Required documents list configurable (type, required/optional, max size, formats). **[built in phase 2]**
- FR-DOC-02 Images resized/compressed on upload; PDFs size-limited. **[built in phase 2]**
- FR-DOC-03 Files stored outside the public web root, served only to authorised users. **[built in phase 2]**
- FR-DOC-04 Verification status per document and per applicant (complete / incomplete / to follow). **[built in phase 2]**
- FR-DOC-05 Each document type can offer an example file (PDF, Word, JPG or PNG) that applicants download without signing in; the school uploads it and switches it on or off per type. Default types include "Surat Keterangan Aktif dari SD/MI" (may follow). **[built: `docs/modules/berkas.md`]**

- FR-DOC-06 The letter from the SD/MI and a recent photo are uploaded inside the registration form and required before a number is issued. [confirmed, D-118]
- FR-DOC-07 Paper documents (KK, birth certificate, parents' and child's ID cards, certificates): staff record receipt per document; due at registration (assisted) or re-registration (self). [confirmed, D-118]

### Card (CARD)
- FR-CARD-01 PDF card: number, name, wave, previous school, method, test status/schedule, QR. **[built in phase 2]**
- FR-CARD-02 QR holds a random token (never NIK/NISN) resolving to a verification page/officer lookup. **[built in phase 2]**
- FR-CARD-03 Reprint any time; always shows current schedule; never creates new data. **[built in phase 2]**
- FR-CARD-04 Availability rule configurable: immediately or after initial verification (committee decision pending). **[built in phase 2]**

### Placement test (TEST)
- FR-TEST-01 Calendar of test days (holidays excluded), sessions, rooms, quotas. **[built in phase 3: rooms, calendar with holidays, sessions + generator, D-059, D-064]**
- FR-TEST-02 Automatic allocation by registration number order, online and offline equal. **[built in phase 3, D-060]**
- FR-TEST-03 Attendance via QR scan or search: Belum Tes / Hadir / Tidak Hadir / Dijadwalkan Ulang. **[built in phase 3: camera/USB scan, search, card check page, D-061]**
- FR-TEST-04 Every schedule change logged (who, when, from → to, reason). **[built in phase 3: `test_schedule_changes` + Riwayat Jadwal page]**

- FR-TEST-05 Test components per year, scores per session roster, draft → approved → published; no automatic pass/fail. [confirmed, D-123]
- FR-TEST-06 Scheduled announcements; personal results on the status page after the access check from the publish time. [confirmed, D-124]

### Re-registration, payments, equipment (DU, PAY, EQ)
- FR-DU-02 Re-registration module with separate statuses per area, exceptions with reason, PDF proof without income. [confirmed, D-127; replaces FR-DU-01]
- FR-DU-03 Parent/guardian interview at re-registration (occupation, education, income as amount or band with status, dependants), special permission; economic data not on the public form. [confirmed, D-126]
- FR-PAY-01 Payments as bookkeeping: fee components, invoices, instalments, receipts, corrections, balance status. [confirmed, D-128]
- FR-EQ-01 Equipment: items and sizes, packages, per-student checklist with extra items, partial hand-over, returns, stock never negative. [confirmed, D-129; replaces FR-SRG-01/02]
- FR-DU-01 (superseded by FR-DU-02) Lookup by QR or number shows data and test status; status Belum / Sedang diproses (optional) / Sudah, with date and officer.
- FR-SRG-01 Uniform status separate: Belum diproses / Dalam proses / Sudah ambil seragam.
- FR-SRG-02 Sizes, packages, stock, transactions. [later]

### Dashboard & reports (RPT)
- FR-RPT-01 Stats per section 7 of the brief, never double counting.
- FR-RPT-02 Filters: method, wave, date range, previous school, each status.
- FR-RPT-03 Export XLSX, CSV, PDF of any filtered list; "to contact" list.
- FR-RPT-04 XLSX import (e.g. bulk offline data, reference schools) with row-level validation report.

### Public website (WEB)
- FR-WEB-01 Pages: Beranda, Profil, Persyaratan, Jadwal Gelombang, Pengumuman, Kontak/Bantuan — content editable by Admin Sekolah. **[phase 2: Beranda actions, Persyaratan, Jadwal Gelombang; the rest and editing in phase 5]**
- FR-WEB-03 Tanya Jawab page for parents: questions grouped by topic, edited by Admin Sekolah, answers link to the real pages; starter questions per school in the client pack. [confirmed, D-072] **[built in the platform round: `/tanya-jawab`, Website → Tanya jawab]**
- FR-WEB-02 Indonesian, friendly, readable URLs (`/daftar`, `/cek-status`, `/persyaratan`).

### Platform (PLT)
- FR-PLT-01 White label: school name, logo, favicon, colours, contacts, footer, card header from settings.
- FR-PLT-02 Modular: features as modules that can be enabled/disabled.
- FR-PLT-03 Optional TOTP 2FA (Google Authenticator) per dashboard user; Super Admin can require it per role.
- FR-PLT-04 Audit log of data changes and logins.
- FR-PLT-05 Breadcrumbs on every page except home; friendly labels.
- FR-PLT-06 Guide pages per role in plain Indonesian, with a search box inside the page: the applicant/parent guide at `/panduan/calon-murid` (public), staff guides at `/admin/panduan/<role>` inside the dashboard, own role only (D-097).
- FR-PLT-07 Visitor analytics, compact: page views, unique visitors/day, top pages (referrers and device type only as simple totals). [confirmed: built-in, no third-party script, not detailed — D-053]
- FR-PLT-08 Messages, not live chat: applicants (through their status page) send messages, criticism and suggestions; the committee reads and replies in an inbox; replies appear on the applicant's page. [confirmed, D-052]
- FR-PLT-09 WhatsApp: ready-message buttons first, then a provider-neutral sending module with queue, log and retries before the tests. [confirmed, D-125]
- FR-PLT-10 Online payment gateway. [later] (payment bookkeeping is FR-PAY-01)

## 3. Non-functional requirements

- NFR-01 Web first, phones follow the same design (D-137); every page works from 360 px to 1920 px; admin dashboard full width.
- NFR-02 HTTPS only (Cloudflare Tunnel); the apps listen on `127.0.0.1` only. The one open port is SSH with key-only login, kept as the last way in because the VPS has no provider console (D-077). **[built: `deploy/server/setup.sh`]**
- NFR-03 Daily automated database + uploads backup with tested restore procedure. **[built: daily `spmb backup` timer (14 days kept), backup before every deploy, `spmb restore`; off-site copy and restore drill at go-live]**
- NFR-04 Non-technical Indonesian language for everyone except Super Admin.
- NFR-05 Personal data handled per UU No. 27/2022 (PDP): minimum data, access control, retention policy.
- NFR-06 Peak load: registration opening day — target 200 concurrent users on a small VPS.
- NFR-07 Accessibility: WCAG 2.1 AA for contrast, labels, keyboard use; motion off under `prefers-reduced-motion` (D-070).
- NFR-09 Frontend: React + TypeScript with shadcn/ui, shadcn studio blocks and Hugeicons, served by CodeIgniter 4 through the Inertia protocol, public pages server-rendered; art is 3D isometric vector. [confirmed, D-132, D-135, D-136]
- NFR-10 Schema follows the school's ERD (students separate from yearly registrations). [confirmed, D-133]
- NFR-08 Runtimes: PHP 8.5.13+, Node.js 24+, MySQL 8.4 (D-069); staging and production as separate Docker stacks on one server, production only runs images tested on staging (D-066…D-068).
