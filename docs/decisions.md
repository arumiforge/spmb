# Decision Log

Append only: a new decision gets the next number; a decision that no longer holds is superseded by a new one and
then removed from this file (numbers are never reused). The rewrite decisions D-164…D-205 set the stack and the
multi-school model; the earlier decisions below are the ones still in force, condensed to the behaviour they fix.

Retired numbers (superseded by the rewrite, never reuse): D-001, D-002, D-004, D-006, D-007, D-010, D-011, D-016, D-018,
D-027…D-030, D-044, D-050, D-051, D-055, D-056, D-063, D-067…D-069, D-077, D-079, D-094, D-113, D-134, D-139, D-140,
D-153, D-154.

## Decisions in force from before the rewrite

### D-003 — Sole contributor, no AI attribution
All commits and PRs are authored by `Arumi Studios <arumiforge@gmail.com>`, without co-author or AI trailers (commit-msg
hook and commit policy check). No bot becomes a contributor: Dependabot security alerts only; dependency updates come
from Renovate under the Arumi Studios identity (changed by D-173).

### D-005, D-020, D-025, D-033 — Modules per school
Features are modules in `app/Modules/<Name>` (routes, permissions, menus, migrations, language files, guides per role),
switched per school with Pennant and limited by the plan. Pengaturan, Pengguna, Profil, Panduan and Riwayat (the audit
log viewer) are core. A module describes itself for the Fitur page (Indonesian label, description, icon), may require
other modules (off while one is off) and may add menu items, audit labels, panels on other modules' pages and install or
demo data. Switching a module off keeps its data (changed by D-169).

### D-008, D-034, D-046, D-052, D-122 — Applicant access without an account
Applicants have no account; the "akun siswa" parents use is this access. Number + birth date (throttled per IP, one
generic error) or the private link `/tautan/<token>` grants the session access to that applicant until 30 idle minutes
pass (a setting). The private-link token is shown once and stored only as a SHA-256 hash; staff with `pendaftar.edit`
can issue a new one (the old one stops working; shown once with a WhatsApp share button; audited). Card QR tokens are
revocable and open only a minimal check page. NIK and KK are masked on the applicant's own page. Parents send messages
and suggestions from that page (no live chat) and the committee (`chat.balas`) replies from an inbox. A one-time code by
WhatsApp may be added once a provider is connected.

### D-009, D-053, D-106 — Visitor statistics without personal data
Built in per school, no third-party script: page views and daily unique visitors come from a one-way hash of IP and
browser with a daily salt; no IP, browser string or other personal data is stored; bots, the staff area and signed-in
staff are skipped. Admin Sekolah (`analitik.view`) sees a summary, a chart, top pages, referrer and device totals and a
dashboard card; the footer shows visitors today, this month and in total (setting, default on) (changed by D-165).

### D-012, D-039, D-040, D-057, D-058 — National SD/MI list
The list of every SD and MI in Indonesia (177,422 schools: NPSN, name, level, status, village, district, regency,
province; public data) ships with SPMB as gzipped per-province files plus a manifest and lives in `spmb_reference`,
imported once per environment and skipped while the manifest version is unchanged. Imports upsert by NPSN, else by name
+ district + regency; they never delete, never change the active flag, never wipe data with empty cells, and log one
event per run. `NP…` numbers are not NPSNs; no Dapodik portal key is used. An unlisted school is typed as "sekolah lain"
and mapped later by admins; configured provinces come first in the search (changed by D-165).

### D-013 — Indonesian locale, staff-only accounts
The locale is Indonesian; the time zone is a school setting (WIB, WITA or WIT). Staff sign in at `/masuk` and out at
`/keluar`. No self-registration and no magic-link sign-in; staff accounts are created by an admin (changed by D-164,
D-169).

### D-014 — Roles are code, assignments are data
Roles and their permissions are seeded per school from code; admins assign roles and may grant extra permissions per
user. Checks are always permission-based. Changing what a role can do needs a release; a role editor is deferred
(changed by D-167).

### D-015 — Audit trail
Each school database has its own audit log: model observers record inserts, updates and deletes with only the changed
columns as old/new values, explicit events are logged by name, and passwords, secrets and tokens are redacted. Applicant
data is written only through models; actions in a support session carry the support marker (changed by D-165, D-167).

### D-017 — Proprietary licence
All rights reserved (`LicenseRef-ArumiStudios-Proprietary`): use only under a written agreement with Arumi Studios;
collaborators use the code only for Arumi Studios work and keep it confidential; customer data belongs to the school;
Indonesian law. `composer.json` says `proprietary`, `package.json` `UNLICENSED` and `private: true`. Dependencies are
MIT, BSD, Apache-2.0 or ISC unless the owner approves (mPDF is the one exception); `THIRD_PARTY_NOTICES.md` lists them.
Every school needs a signed licence or service agreement (changed by D-164).

### D-019 — Brand colour
Each school sets one brand colour; the whole primary scale is derived from it in the browser, with no CSS build per
school (changed by D-164, D-169).

### D-021, D-022, D-024 — Staff accounts and two-step verification
Admins never type passwords for others: a new account or a reset gets a one-time temporary password, shown once and
changed at the next sign-in. Deactivation keeps the data, refuses sign-in and can be undone; no hard delete. Only Super
Admin (`pengguna.kelola-admin`) manages Super Admin accounts and that role; Admin Sekolah manages other Admin Sekolah
accounts. Nobody deactivates themselves or changes their own roles. An admin can switch off a user's two-step
verification when phone and recovery codes are lost. Super Admin chooses roles that must use it (`sistem.keamanan`);
their members are sent to setup until it is on and cannot turn it off; for everyone else it is optional. Five wrong
codes cancel the sign-in; recovery codes are shown once. Built on Fortify (changed by D-164, D-167).

### D-023 — CSRF and security headers
Every request gets CSRF protection and security headers; sign-in and the two-step code are rate limited.

### D-026 — Friendly error pages
Errors show a friendly page in the dashboard layout for signed-in staff and the public layout otherwise, with the
school's WhatsApp link for visitors when set. If rendering fails, a self-contained page (inline CSS, no settings or
database) is returned. No technical details outside development.

### D-031, D-049, D-117 — Registration numbers
The format is a strategy chosen in the school's settings (default `PMB-{YEAR}-{0000}`). Tokens: `{YEAR}`, `{YY}`, the
zero-padded sequence (`{0000}`, `{NNN}`), initial wave `{G}`, initial class code `{K}`, and one random part `{ACAK}` (4)
or `{ACAK:n}` (1…5) of uppercase letters and digits without O, I, L, 0, 1. One counter per scope (academic year by
default, or never restart), incremented under a row lock inside the registration transaction for all classes, methods
and waves. The number is assigned on submit, shared by online and offline, unique, never changed by later edits and
never reused (gaps are intended). When the sequence would exceed its digits, issuing stops with a clear message and
staff are warned beforehand. The SMP NU Al Ma'ruf preset uses `{YY}{G}{K}{NNN}`, e.g. 2711001 (changed by D-169).

### D-032, D-045 — Duplicate warnings without leaking data
Duplicates are matched within the academic year on NIK, NISN, or normalised name + birth date. On the public form a
match never blocks and never shows the other record: a neutral hint points to "Cek Status" and the record is flagged as
a possible duplicate. Staff entering a registration see the matches and confirm before saving (still flagged). Committee
review is audited.

### D-035, D-041, D-042 — Registration card
The card is available immediately (default) or after the committee marks the applicant "Sudah diperiksa" (a setting);
`kartu.cetak` can always print. It fills the top half of an A4 sheet with a cut line, black on white, with a box for a
3×4 photo and a vector-drawn QR, and renders through `PdfRenderer`. Card and document writes log one meaningful event
each (`card_issued`, `card_revoked`, `card_printed`, `document_uploaded`, `document_replaced`, `document_to_follow`,
`document_verified`); scan times are not audited (changed by D-170).

### D-036, D-043, D-098, D-118 — Documents
Files live in R2/S3 under the school's prefix (local disk in development), served only after checking `pendaftar.view`
or the applicant grant. Extension, real MIME type and size are checked per type; images (up to 10 MB) are turned
upright, resized to 1600 px on the longest side and saved as JPEG (quality 80, white background, no metadata), and the
type's limit applies to the result; PDFs stay as uploaded. Replacing keeps the old version; status (incomplete, pending,
to follow, complete) is recomputed after each change. Applicants cannot replace a valid document or touch a cancelled
registration; "Menyusul" only for types that may follow; a used type is hidden, never deleted. Each type is an upload or
paper, due at registration when assisted and at re-registration when self-registered; staff record paper receipts (date,
officer, note) and never ask again. The form requires "Surat Keterangan Aktif dari SD/MI" (`sk-aktif`; PDF/JPG/PNG ≤ 5
MB, school template to download, the SD/MI's own format accepted) and a recent photo (JPG/PNG ≤ 2 MB) before a number is
issued, held as a draft until saved. A type may carry one example file (PDF, Word, image), switchable (changed by
D-165).

### D-037, D-048, D-120 — Applicant form fields
Fields come from a typed form builder per school; each configurable field is Wajib, Tidak wajib, Hanya diisi petugas or
Tidak ditampilkan. Always required: name, gender, birth place and date, address, parent WhatsApp number, previous
school, and one father, mother or guardian name (D-046). Defaults: NISN required, NIK and KK optional, occupation and
income staff only (D-126). Also: RT, RW, postal code, child order, siblings, owner of the main WhatsApp number
(required), alternative phone, achievements; school type and NPSN come from the SD/MI list. NIK is masked in lists.
Occupation and income lists are school settings (Dapodik categories by default) and the chosen text is stored (changed
by D-169).

### D-038 — Table names
Tables have English names; status codes are stored in English and labelled in Indonesian. The SD/MI and region lists are
the reference tables `schools` and `regions` in `spmb_reference` (changed by D-165).

### D-047 — Quota per wave
Each wave has a quota mode: `none` (information only), `close` (online registration closes when the wave's applicants
reach the quota) or `online_limit` (closes when online applicants reach the online quota, e.g. 150 of 200). Staff can
always register at school; cancelled and deleted applicants do not count.

### D-054 — Brand images
Brand images are school settings: square logo, landscape logo for light and dark, app icon (512 px), link-preview image
(1200 × 630), favicon, and the parent organisation's name and logo ("Di bawah naungan"), uploaded in Pengaturan →
Identitas Sekolah or set by the preset (originals kept as data in `clients/<school>/`). Pages carry Open Graph and
Twitter tags, `theme-color` and `apple-touch-icon`; headers show the landscape logo (dark version in dark mode) or logo
+ name (changed by D-169).

### D-059, D-060 — Placement test model and automatic allocation
Module Tes. A session is one room, date and time with a quota (default: room capacity) and an optional wave. Holidays
get no sessions. Each applicant has at most one current seat (pending, present, absent, rescheduled); every change is
also a row in an insert-only log; a cancelled or deleted applicant frees the seat. With `tes.atur` staff preview and run
the allocation for one or all waves from a start date (default tomorrow): applicants of the year with an eligible status
(a setting), without a seat, with complete documents only if that setting is on, placed in registration order into
active sessions in time order up to the free seats. A rerun only places applicants without a seat; nobody is moved;
those left over are reported.

### D-061, D-064 — Attendance and test details
Panitia and Petugas Tes (`tes.kehadiran`) record Hadir / Tidak hadir on the roster with a camera scanner, a field for
USB scanners and typed numbers, or "Catat Hadir" on `/kartu/<token>`; someone at another session is moved there ("Hadir
di sesi lain", logged). After the session's end time the rest can be marked absent in one step; marks can be undone
(back to "Belum tes") on any day and are audited; a revoked card is refused. A session with any assignment is
deactivated, not deleted; a room in use cannot be deleted; overlap checks count inactive sessions; changing a session
with participants needs confirmation. "Past" means before today; a move to an earlier date needs `tes.atur`; removing
someone marked present needs the mark undone first. Seat events (`test_assigned`, `test_moved`, `test_removed`) are
audited on the applicant.

### D-062 — Schedule shown to applicants
When the school shows schedules (setting, default on), the applicant's page shows day, time, room, location, status and
the school's instructions, and the card's "Jadwal Tes" line the session; otherwise both say "Belum dijadwalkan". The
card reads the current schedule each time it is printed.

### D-065 — First school's domain
SMP NU Al Ma'ruf Kudus uses `spmbsmpnualmarufkudus.web.id`. Server IPs and ports stay out of the repository (changed by
D-166, D-172).

### D-066 — One Docker Compose stack per app behind Cloudflare Tunnel
Every app is its own Compose stack (own network, database, volumes) publishing one port on `127.0.0.1` from the server's
port list; nothing listens publicly. `cloudflared` and Cockpit run on the host, so admin access survives a broken
Docker; Cockpit and SSH are reachable only through the tunnel behind Cloudflare Access. An idempotent setup script
prepares a server and never turns off the access in use; a replacement server needs setup, its stacks and a restore of
each stack's backup (changed by D-172).

### D-070 — Visual rules
Icons (Hugeicons) sit next to text in `currentColor` with no tinted shape behind them. No eyebrow labels, no decorative
lines at headings, no cards with a coloured top or side border. Rich visuals and animation are welcome if every feature
works on mobile and desktop and `prefers-reduced-motion` is respected. Charts never overlap text at 360 px. Rules live
in `spmb-ui`.

### D-071 — Writing standard
`bahasa-indonesia-plain` (plain language, EYD, inclusive and trauma-informed, number literacy, RASA) is the standard for
Indonesian text; `spmb-copy` keeps the glossary, the "Anda" form and the guide structure. Headings, buttons and labels
use sentence case.

### D-072 — Public Tanya Jawab page
`/tanya-jawab` (asked for by the owner despite the "no FAQ" advice): questions grouped by topic, edited by Admin
Sekolah, starter questions from the school's preset. Answers point to the real pages (jadwal, persyaratan, cek status)
instead of repeating them.

### D-073 — Codex makes the visual assets; identity
Codex makes all illustrations, special buttons, art and patterns from briefs Claude writes in `ai/`; Claude installs
them. The identity is santri, Islamic, Nahdlatul Ulama, Indonesian and Bhinneka Tunggal Ika: warm, respectful, inclusive
of every region, no stereotypes. School marks stay in settings and presets; generic assets work for any school.

### D-074 — Cloud setup lives in the repository
`.claude/cloud/setup.sh` is the one setup script for Claude Code cloud environments, run by a one-line bootstrap in each
account; `docs/cloud-environment.md` lists the settings (no secrets). Runtime changes reach every account at its next
fresh session (extended by D-174).

### D-075 — How Codex delivers visual assets
Codex delivers ready-to-install files plus masters in one PR per batch into `main`, never merged by Codex;
`ai/tools/check_assets.py` checks names, sizes, budgets and SVG/CSS safety before Claude installs. Patterns and dividers
are `#000` SVG masks painted with the brand colour; buttons and loaders use `currentColor`. `AGENTS.md` points Codex to
`ai/CODEX.md`.

### D-076 — Staging runs as production
Staging runs in production mode and holds test data only, never a copy of production personal data; demo schools there
are made by provisioning with a demo preset (changed by D-166).

### D-078, D-083 — Light theme by default; art in dark mode
Every page starts light whatever the device theme; dark mode only after someone picks it with the toggle (remembered per
browser as `spmb-theme`). The self-contained error page is light only. No plate or background is added behind art in
dark mode; images are shown as delivered and must read on both themes.

### D-080 — Sign in with email or username
One field "Email atau nama pengguna" plus the password: a value with `@` is an email, anything else the username.

### D-081, D-092 — Public top bar and footer
A small bar above the public header (from `md`) carries the school's social media links and the staff sign-in link; on
phones the menu carries the same links. Social links are school settings, hidden when empty. The parent organisation
(logo + "Di bawah naungan") is the right-hand footer column on desktop and the last block above the copyright bar on
phones. Phones follow the web layout (D-137).

### D-082, D-090 — Own art for the home page and empty states
Every home-page card, each "Cara mendaftar" step (small scenes with people, 4:3, ≤ 800 px, ≤ 110 KB, on an art
background of brand-coloured masks) and every button with a unique function gets its own Codex art, and each distinct
empty state its own art. Art used as icons may float and tilt in a small three.js scene loaded after the page is idle;
the plain image stays without WebGL, on slow devices and under reduced motion.

### D-084 — Hero slideshow
The home hero is an automatic slideshow (crossfade about 6 s, no dots, pauses on hover, focus and hidden tab, still
under reduced motion) of up to 6 pictures uploaded in Identitas Sekolah → Tampilan, with edges fading into the page;
without them the school's logo shows on a brand-tinted panel (D-149).

### D-085, D-091, D-096 — Location and contacts on the home page
Admin Sekolah pastes a Google Maps embed in "Peta lokasi"; only an `https://www.google.com/maps/embed?…` URL is stored
and shown in a lazy `<iframe>` (`strict-origin-when-cross-origin`); without one Google's keyless search map for "school
name, address" is used. "Lokasi dan kontak" shows one contact card (address, phone to call, WhatsApp, email) and one map
card to its right from `lg` (below on smaller screens) with "Buka petunjuk arah", hidden when there is no map. The
footer repeats phone and email.

### D-086 — Public assets minified
The build minifies every public asset (CSS, JS, SVG through svgo); SVG originals stay readable in `resources/img/`, WebP
masters in `ai/generated/`.

### D-087 — Developer credit and slogan
Public and dashboard footers end with the plain text "Developed by : Mr. F". The setting "Slogan sekolah" shows under
the school name on the home page and in the footer (preset SMP NU Al Ma'ruf: "Beriman, Cerdas, Terampil, Mandiri,
Berakhlaqul Karimah dan Berwawasan Lingkungan").

### D-088 — Folding text, highlighted contents, date picker
Long blocks fold with "Lihat selengkapnya" / "Tutup" (accessible, open without JavaScript); guide contents highlight the
section in view. Dates use the app's own Indonesian date picker (quick month and year choice for birth dates, typing
allowed) on top of the native input.

### D-089 — No disability or assistive devices in illustrations
No wheelchairs, hearing aids, canes, crutches, prosthetics, sign-language poses or ramps as a subject; diversity shows
through regions, skin tones, ages, builds, kerudung styles and everyday clothing; glasses are fine.

### D-093 — Official name
The default tagline (title, link previews, hero) is "Sistem Penerimaan Murid Baru (SPMB)"; a tagline the school writes
wins.

### D-095 — Link to the website; aligned form fields
The dashboard has "Lihat halaman depan" (new tab) in the top bar from `sm` and at the foot of the side menu.
Side-by-side form fields share row tracks, so a long label never pushes its input lower than its neighbour's.

### D-097 — Staff guides inside the dashboard; in-page search
The public site keeps only the guide for applicants and parents (`/panduan` opens it while it is the only one). Staff
guides live at `/admin/panduan/<peran>` behind sign-in: each staff member reads their own role's guide, Super Admin all
of them, another role's guide answers 404. Guides and Tanya Jawab have an in-page search: parts without all words hide,
matches are marked, folded parts open, a polite live message gives the count; Escape or clearing restores the page;
hidden without JavaScript.

### D-099 — "Persiapan sistem" checklist
The school dashboard lists what is still missing: identity (name, logo, address, phone; email, map and social links as
suggestions), registration (academic year, waves, an active wave, online registration, documents), placement test
(rooms, sessions), website answers still marked `[ISI SEKOLAH`, staff accounts (own two-step verification as a
suggestion). Steps link to their page, show only to users who may open it, skip switched-off modules, and the card folds
when done; Admin Sekolah and Super Admin see it. The platform panel has its own provisioning checklist (changed by
D-168).

### D-100, D-102 — Folding cards; one column of full-width cards
Dashboard cards and settings sections open and close by their title (also without JavaScript); the browser remembers the
state per page; a card with an error always opens; "Buka semua / Tutup semua" on pages with several. Forms and settings
show sections one below the other at full width; from 2xl a sticky rail ("Isi halaman") lists the sections (current one
highlighted, a red dot on errors) and repeats the save button. Summary pages keep several cards per row.

### D-101 — Server condition in the platform panel
A read-only page in the platform panel shows upload limits against the largest document limit, runtime limits, storage,
disk, memory, database and app facts with a status (Aman, Perhatian, Masalah, Info) and a hint; technical terms allowed.
A school's Super Admin sees only its own limits and usage (changed by D-167).

### D-103, D-104 — "Berita singkat" and "Popup beranda"
Berita singkat (default off): short items (≤ 160 characters, optional link, show-from/until dates, order) rotate one at
a time in a slim bar under the public header (3–30 s, default 5), pausing on hover, focus and hidden tab, with
previous/pause/next, static under reduced motion, all listed without JavaScript. Popup beranda (default off, `/` only,
accessible dialog): title, text, optional image, button and attachment (PDF, Word, Excel), dates, and a frequency (once
per version, once a day, every visit); dismissal is remembered per version; admins preview it at `/?popup=pratinjau`.

### D-105 — Editable footer links; social icons
Website → Tautan bawah website manages the footer's "Tautan" column (label, internal path or https address, order,
shown/hidden, up to 12, "Kembalikan ke bawaan"; default Cek Status, Tanya Jawab, Panduan); links to switched-off pages
are hidden. The footer shows round icon buttons for the filled-in Instagram, Facebook, YouTube, TikTok and WhatsApp
links.

### D-107, D-108 — Step-by-step registration form; timeline; demo applicant
The public form is one form in steps (Data calon murid, Alamat, Orang tua atau wali, Sekolah asal, Periksa dan kirim)
with a numbered stepper ("Langkah 2 dari 5" and a progress bar on phones), checked per step, ending in a summary with
"Ubah" links; one long page without JavaScript. The guardian part first asks whether there is a guardian ("Tidak ada
wali" by default); with "Ada wali" the guardian's name is required. An explicit consent tick is checked on the server
too. The home "Cara mendaftar" is a numbered timeline. Demo data includes "Contoh Lengkap – Aisyah Putri Ramadhani", a
complete applicant with every field and valid documents.

### D-109 — Public site in Indonesian, English and Arabic
Every page a visitor or applicant sees is in Indonesian (`/`), English (`/en/…`) and Arabic (`/ar/…`, right to left);
slugs stay Indonesian. The switcher remembers the choice but never redirects ("Continue in English" bar instead).
School-typed text (slogan, Q&A, news, popup, footer labels, documents, wave names) has optional English and Arabic
fields; missing text falls back to Indonesian. The dashboard, PDFs, the card QR and applicant data stay Indonesian;
staff and file addresses get no prefix. Claude's draft translations go live directly. Each extra language is a school
setting; a switched-off one redirects (302) to Indonesian. Arabic uses Noto Sans Arabic with Western digits; statistics
count `/en/jadwal` and `/jadwal` as one page (changed by D-169).

### D-110 — "Tanya Asisten": quick choices, Tanya Jawab first, AI last
An optional help widget (default off) on public pages and the applicant page: quick choices (Cara daftar, Persyaratan,
Jadwal, Biaya, Cek status, Hubungi panitia), then the school's Tanya Jawab, then AI answering only from the school's own
content, refusing other topics and never reading applicant data; otherwise it hands over to the committee's WhatsApp.
Limits count AI answers: 10 per visitor and 300 per school per day (changeable) within the plan. AI providers (Prism,
failover, a failing one rests 5 minutes) and encrypted keys are platform settings, never sent to the browser; Admin
Sekolah (`asisten.atur`) runs the widget, greeting, choices, picture and question log. Questions are logged without IP,
long numbers and emails masked; the widget says it is automatic and asks for no NIK; a page view starts no session
(changed by D-164, D-167, D-168).

### D-111 — National region list; Statistik
Indonesian regions (Kepmendagri 300.2.2-2138/2025, source `cahyadsn/wilayah`, MIT) live in `spmb_reference`. The form
picks province → regency/city → district → village with search (`/wilayah/daftar`, `/wilayah/cari`), storing codes and
official names ("Kab. X" for display); a school region code preselects the regency. Statistik (`laporan.view`, CSV with
`laporan.export`) shows by year, wave and status: applicants per village, district and regency, origin schools, parents'
occupation and income, guardian, gender, religion, age, SD/MI and public/private origin, online vs at school,
registrations over time, document completeness, a few cross-tabs. Groups below 3 show "< 3"; bars and tables, no maps
(changed by D-165).

### D-112 — Server check first; rules for shared servers
The first command on any server is a read-only check (Fondasi `check.sh`) that reports the state and the next command.
Fondasi `setup.sh` works on fresh and busy servers: keeps existing Docker packages, merges daemon settings, never
restarts Docker while containers run, keeps the firewall off while a public service is not allowed. Every app on a
shared server uses `/opt/apps/<app>`, a line in `/opt/apps/PORTS`, `127.0.0.1` only, its own project, network and
volumes, health checks, log limits, own deploy credentials and a tunnel route (changed by D-172).

### D-114 — Parallel agent work
One coordinator per session runs at most 3 sub-agents per wave, each in its own worktree (`scripts/agent-worktree.sh`,
own test database) with a disjoint file list; sub-agents run affected tests, commit locally, never push. Only the
coordinator edits shared files (progress, changelog, decisions, next-session, manifests and lock files, the permission
registry, `ai/README.md`, `.github/`, `.claude/`) and hands out D-numbers and migration timestamps. Agent branches merge
into the batch branch when tests pass; after each wave the full suite runs, then push, `scripts/ci-wait.sh` in the
background, fix forward. One PR per batch into `main`, merged by Arumi Studios; procedure in `docs/coordination.md`
(extended by D-173).

### D-115, D-116 — Classes and final statements
An applicant picks a class before the form (preset SMP NU Al Ma'ruf: "Kelas Reguler" 1, "Kelas Tahfidz" 2); classes
(name, one-digit code, description, active, order) are a school setting. The initial class code is kept apart from the
current class; a later change needs a reason and is audited. The last step shows "data yang diisikan benar" plus the
chosen class's statements (Tahfidz: "siap dan bersedia untuk mondok"), all unticked; sending stays disabled until all
are ticked, changes clear the ticks, and the server refuses without issuing a number. Each answer is stored with text,
version and time in consent records, never deleted.

### D-119 — Assisted registration on the public form
Staff help parents on the same public form, which asks the method ("mandiri" or "dibantu di sekolah"), stored as
information, never as a permission. The dashboard form stays as a labelled backup (quota full, corrections). "Dibantu"
does not mark paper documents as received.

### D-121 — Waves with time, status and dates
Waves open and close at a date and time in the school's time zone, never overlap within a year, and show a derived
status (belum dibuka, aktif, ditutup, selesai). A wave holds an announcement time, re-registration start and end, and a
flag printing "Jadwal tes pemetaan akan diinformasikan melalui website resmi SPMB dan WhatsApp yang terdaftar" on the
card until a seat is assigned. The server sets the wave from the time the form is saved.

### D-123, D-124 — Test scores and announcements
Test components are set per academic year (score with min/max and optional weight, or a grade). Results are entered per
session roster and move draft → approved → published with versions; attendance has "selesai". The test never decides
admission alone. Announcements are per year and optional wave with draft, approval and a publish time; general ones are
public; an applicant's own result shows on the status page only after the access check and from the publish time, per
group or per applicant. Drafts never leak.

### D-125 — WhatsApp in two steps
First, buttons opening WhatsApp with a ready message. Then a provider-neutral sending module: templates, recipients by
wave, session, class, status, instalment, equipment or person, queue, de-duplication, retries, delivery log and a
provider webhook. The school pays the provider; the plan limits messages per month. A failed message never undoes a
registration or publication (changed by D-168, D-169).

### D-126 — Economic data only in the re-registration interview
Occupation, income, education and dependants are never asked on the public form. At re-registration staff fill a
resumable parent/guardian interview: occupation, education, income as an amount or a band (never both) with a status
keeping known, no income, unknown and not applicable apart, dependants, notes, officer. It needs a special permission.
Income never appears on cards, announcements, WhatsApp, receipts, proofs or general exports; Statistik shows only totals
(groups below 3 hidden). The interview is not a selection test.

### D-127 — Re-registration
Staff find the applicant by number or QR, check paper documents, run the interview, record payments and equipment, and
confirm with a PDF proof (no income). Statuses are kept per area: registration, documents, test, result, re-registration
(belum, dalam proses, sudah, mengundurkan diri, batal), payment, equipment, administration (belum lengkap, lengkap,
ditutup), interview (belum, dalam proses, selesai, pengecualian disetujui). Exceptions need a reason; "sudah" with open
instalments is a setting.

### D-128 — Payments as bookkeeping
Module Pembayaran: fee components per year, discounts and scholarships, one invoice per registration with snapshot
lines, instalments with due dates, payments (cash or transfer, reference, optional proof, officer, verification,
idempotency key) each with a receipt PDF, corrections and refunds as separate approved entries with a reason (never
deletes). Exact decimal amounts. Status from the balance: belum bayar, cicilan, lunas, lebih bayar, bebas biaya. A fee
change never changes existing invoices.

### D-129 — Equipment with checklist and stock
Module Perlengkapan: items and size variants in settings, packages per year, per-student entitlements and extras,
hand-overs and returns as movements ("Sebagian" when partial), stock in, out and correction in the same transaction and
never negative, receipts and "not yet received" lists. Preset SMP NU Al Ma'ruf items: kain seragam, bet seragam, ikat
pinggang, kaos kaki putih, kaos kaki hitam, dasi, topi, iket kepala, baju koko, sarung batik sekolah.

### D-130, D-131 — Staff roles; no technical handover
Each school has its own Super Admin, Admin Sekolah, Panitia, Bendahara (payments, finance reports), Pimpinan (dashboard,
Statistik, reports, read only), Petugas Perlengkapan, Petugas Tes (attendance, score entry), plus applicant access
(Siswa). A user may hold several roles; checks are permission-based; the interview permission is granted per user, never
by role. The school never receives source code, repository, servers, hosting, domain or backup access; it works through
its own accounts and user guides (changed by D-167).

### D-132 — React through Inertia
Every page is React + TypeScript with shadcn/ui and shadcn studio blocks, Hugeicons, Tailwind CSS v4 and Vite, served
through Inertia; public pages are server-rendered (Node at run time). shadcn studio and Hugeicons Pro licence keys are
never committed; `THIRD_PARTY_NOTICES.md` records them (changed by D-164).

### D-133 — Schema follows the school's ERD
Students (master identity) are separate from yearly registrations; the schema has academic years, waves, origin schools,
guardians, registration history, consent records, documents with versions, test rooms to summaries, announcements,
re-registrations, interviews, fees, invoices, payments, equipment and notifications, plus SPMB's own conventions (audit,
permissions, settings, reference lists). `docs/data-dictionary.md` maps it to PostgreSQL; no data is moved (changed by
D-171).

### D-135, D-141 — 3D isometric vector art
All illustrations, home and step art and empty and error states are 3D isometric vector art (geometric shapes, flat
shading with soft light and shadow faces), never mixed with another style, made by Codex (identity of D-073); the brand
colour stays swappable. True 2:1 grid (about 26.57°); one SVG per asset for light and dark, recoloured by `--art-*`
tokens, so React inlines it. Budgets: page ≤ 40 KB, module ≤ 25 KB, state ≤ 20 KB, share SVG ≤ 60 KB plus PNG/WebP ≤ 200
KB at 1200×630.

### D-136 — Licensed sources in `pro/`
The shadcn studio package and the Hugeicons Pro SVG set live unchanged in `pro/shadcnstudio/` and `pro/hugeicons/` as a
reference; the app copies and adapts the components it needs (Radix variants by default) and compiles only the icons it
uses. `pro/` stays out of image and asset builds; the repository stays private, Pro source is never published or given
to schools.

### D-137 — shadcn studio's UI and UX; phones follow the web
Layout, navigation, forms, tables and states follow shadcn studio patterns for the public site and the dashboard; any
React library may be used within the licence rule (D-017). Phones follow the web layout responsively (e.g. the sidebar
becomes a sheet), with no phone-only patterns; every page must work well on a phone.

### D-138 — One stage per session
Each session reads `docs/next-session.md`, does that stage only, updates `docs/progress.md`, writes the next
`docs/next-session.md` (stage, base, files and decisions to read, scope, definition of done, the stage after), pushes
and stops. Sub-agents may run inside a stage; `docs/next-session.md` is coordinator-owned.

### D-142, D-143 — Frontend conventions: SSR, props, layouts, kits
A public page asks for SSR explicitly and falls back to client rendering when the SSR server fails or times out (1.5 s).
Shared props include `languages` and `urls`; flash messages show in a toaster; the theme is stored per browser and
applied before paint. Pages set a persistent layout; admin pages pass `title`, `description` and `breadcrumbs`;
403/404/500 render the React error page. The form kit uses react-hook-form and zod and puts server errors on the fields;
tables use `page`, `per_page`, `sort` (`-col`), `q`, `filter[key]` with server-side whitelists, matching `%` and `_`
literally. Server-rendered public pages are indexable with hreflang; all others `noindex` (changed by D-164).

### D-144 — Counter scope, waves, default document types
Numbers count per academic year (`year:<academic_year_id>`, or `all`). Every registration has a wave. The default format
is generic; a school's own comes from its settings or preset. Default types: `foto` (2 MB, printed on the card) and
`sk-aktif` (5 MB, may not follow) are uploads in the form; the rest are paper (changed by D-171).

### D-145 — Settings, deletes and users
Field modes are one map per school (required, optional, staff, hidden); core fields are fixed and one parent or guardian
name always stays. The academic years table is the source of truth (one current year, not archivable). A year, class,
statement or wave is deleted for good only while unused, freeing its code; at least one class stays active; closing
times are saved as `:59`. Only one document type, a JPG/PNG upload, prints on the card; paper types never sit in the
form; sizes 100 KB–10 MB; the page is "Daftar Berkas". Users hold several roles; the interview permission is per user
(none, view, view + edit), audited; Super Admin is hidden without `pengguna.kelola-admin`; the last active Super Admin
cannot be demoted or deactivated.

### D-146 — Public registration form details
The upload draft token lives only in the server session; drafts are kept 24 hours and move into the documents in the
same transaction as the number, consent records and history, so a failure uses no number. The success page data is a
one-time session value; reloading leads to Cek Status. Online registration closes when the year's sequence is full, and
the closed page names the reason and the next opening. The method question sits on the class choice screen. Server
checks: religion one of six options, child order and siblings 0–20, a listed school copies name, NPSN and level. Posts
are limited to 5 a minute per IP, uploads to 20. Consent records store the binding Indonesian text and version whatever
the language read. E2E tests use Playwright with `data-testid` hooks (`daftar-*`).

### D-147 — Switched-off modules have no routes
A module that is off for a school (Pennant) has no routes: its pages answer 404 and its named routes do not exist; links
into another module check that it is on unless it is core or required. Tests guard the rule (changed by D-169).

### D-148 — Applicant access and card details
A failed lookup shows one text inside the form for any wrong input; lookups are limited per IP even when right; the
private link has its own limit at twice that. The status page shows its areas in a fixed order, without switched-off
modules. Applicants upload only for a missing type or one rejected or marked "Perlu diganti". Parents edit only address,
RT/RW, region names, postal code, phones, phone owner and email (audited); a changed region name clears its code;
cancelled registrations are read-only. Without an available card the download returns to the status page with a warning.
The card photo is the current, not rejected, card-type file, else the "Tempel pas foto" box. `/kartu/<token>` shows only
state, number, name, class and wave (a link for `pendaftar.view`), `noindex`, not cached.

### D-149 — Public site details
The wave clock is the app clock, so statuses and test dates agree. The home hero shows the school's photos, else its
logo on a brand-tinted panel, with no art on first paint. The banner hides while registration is closed and the timeline
names the next opening. Every public page (`/daftar` and `/cek-status` included) has an SEO head (description, canonical
without query, hreflang, Open Graph, share image). Tanya Jawab and guide search runs in the browser, guides split at
`<h2>`. An Asisten conversation survives page changes. Long school-typed texts render open on the server and fold after
hydration.

### D-150 — Staff registration pages
Dashboard blocks follow permission and module (registrations, upload queue, today's sessions, visitors, "Persiapan
sistem"); only the registration area counts cancelled ones. NIK, NISN and KK show in full on the detail page only with
`pendaftar.edit`; lists show a masked NISN. The audited XLSX export (`pendaftar.export`, Admin Sekolah) never carries
income, occupation, interview data or tokens. A private link is shown once when made. The staff backup form uses the
public checks in staff mode, may pick any wave of the year and has no uploads. Delete is soft with a reason; cancelling
needs a note and can be reversed to "Terdaftar"; documents of cancelled registrations are frozen; receipt dates are
never in the future. Ready WhatsApp messages start "Halo Bapak/Ibu", no religious greeting. Staff see the test seat even
when it is hidden from applicants.

### D-151 — Tes pages
`tes.atur` (rooms, calendar, sessions, generator, scheduling, settings) is Admin Sekolah and Super Admin; Panitia and
Petugas Tes have `tes.kehadiran`. A full session takes an applicant only with `tes.atur` and an explicit tick. The
generator previews without saving and rechecks on create. Rooms and sessions in use cannot be deleted; holiday ranges
are at most 60 days and named. One applicant's schedule is at `/admin/pendaftar/<id>/tes`. Automatic scheduling has a
fixed order and shows counts per wave. A scan or typed number only shows who it is; staff then tap "Catat Hadir" (face
check). A number matches anywhere from four characters, else by its last digits.

### D-152 — Sortable lists, Riwayat, Statistik, guides, error pages
Manually ordered lists (Tanya Jawab, footer links, Asisten choices) are sortable with the keyboard too; a reorder takes
the exact full id list, saves in one transaction with one audit entry. AI keys never reach the browser. Riwayat shows
readable before/after values, never raw JSON. Statistik never sends groups of 1–2 to the browser; charts (Recharts) have
a text summary and a table view; Pimpinan reads Statistik and Pengunjung and downloads with `laporan.export`.
`/admin/panduan` lists own guides first and searches all readable ones; other roles' guides show by name only. Error
pages offer visitors a WhatsApp button. Attendance staff see the applicant photo read-only, and `/kartu/<token>` offers
signed-in staff "Catat Hadir".

### D-155 — Test scores in detail
Scores belong to Tes (group "Nilai"): `nilai.atur` (components) and `nilai.setujui` (approve, announce, reopen) for
Admin Sekolah and Super Admin, `nilai.input` also for Panitia and Petugas Tes; one person may enter and approve. A
component with results keeps its kind and range and can only be switched off; weight changes recompute the year's
summaries. Only children present or finished get values; only drafts change; one invalid value fails the save; every
write adds a version and one audit event per child. "Buka lagi" (reason ≥ 5 characters) returns a score to draft and
hides it. Weighted total = Σ(score × weight) ÷ Σ(weight); summary status = least advanced component; a summary never
decides admission. Parents see scores only when every active component is announced, never notes, never on cancelled
registrations or the card; numbers in Indonesian format.

### D-156 — Announcements and admission results
Module Pengumuman ("Pengumuman dan Hasil Seleksi"): `pengumuman.kelola` and `pengumuman.setujui`, both Admin Sekolah and
Super Admin. Items are visible when approved or published and their publish time has passed, checked at query time
(exact to the minute). An applicant sees a result only through a visible result announcement it is attached to. Outcome
codes are school settings (default diterima, cadangan, tidak_diterima shown "Belum diterima"); placed outcomes need a
class; codes in use are fixed. Editing a published announcement returns it to draft; slugs are unique and fixed once
public; only drafts can be deleted. Public `/pengumuman` (three languages, SSR) never names children. Only approved
results attach; a showing result is never moved; attaching to a visible announcement publishes at once (with a count
warning). Cards never show results.

### D-157, D-158, D-159 — WhatsApp sending (Fonnte, module Pesan)
Schools use Fonnte through a provider-neutral module (fake driver for tests and demo; the Fonnte driver tested only with
a mocked client; no token in the repository). The school's Super Admin connects it in Pengaturan → Layanan WhatsApp
(`sistem.modul`); the token is encrypted and only its last 4 characters reach the browser. The webhook URL carries a
random secret; wrong calls get 403 and are not stored; statuses only move forward (a failure after "sent" and before
"delivered" allows a resend). Without a provider nothing is queued and ready-message buttons are offered. Module Pesan:
Kirim Pesan, Riwayat Pesan (`pesan.kirim`), Templat Pesan (`pesan.atur`). Placeholders are a closed list (nama, nomor,
sekolah, kelas, gelombang, tahun_ajaran, tautan_cek, jadwal_tes, hasil) without income, interview, NIK/NISN or payment
data. A de-duplication key and a one-time form key prevent double sends; retries after 1, 5, 15 and 60 minutes; the
hooks "registration received" and "result published" queue only after their save commits and never fail it. Cancelled
registrations are skipped unless asked for; phone numbers show only the last 4 digits (changed by D-167, D-168, D-169).

### D-160, D-162 — Re-registration in detail; proof, lists and dashboard
Module DaftarUlang ("Daftar Ulang dan Wawancara"). Only children whose placed result is visible to the parents may
re-register. `daftar-ulang.proses` (Admin Sekolah, Panitia), `daftar-ulang.view` (also Pimpinan), `daftar-ulang.setujui`
(Admin Sekolah: confirm despite open conditions, exempt the interview, reopen). Lookup by number or card QR, never
NIK/NISN. Flow belum → dalam_proses → sudah; withdraw, cancel and reopen need a reason. Proof number `DU-<start
year>-<NNNN>`, never reused. The workspace has Ringkasan, Berkas Asli and module tabs whose props carry no restricted
data. The proof PDF (only when "sudah") and the audited XLSX list carry no interview answers, economic data or reasons;
a dashboard card shows counts per status.

### D-161 — Parent interview and income
The interview tab is sent only to users holding the per-user `wawancara.view` or `wawancara.edit` (no role has them, not
even Super Admin). Per guardian: occupation, education, income status (known, no_income, unknown, not_applicable), for
"known" a monthly amount or a band, never both, dependants (0–30), notes. Drafts resume; "Selesai" locks; "Buka lagi"
needs a reason. Audit events mark only which fields changed ("diubah"), never values. Income, occupation, education and
dependants never appear in exports, lists, the dashboard, the proof, WhatsApp or props of users without the permission;
a leak test guards it. Pengaturan → Wawancara holds the occupation, education and income band lists.

### D-163 — Guides for the interviewer
A guide may name permissions; users holding one read it as their own. "Pewawancara" is for `wawancara.view` or
`wawancara.edit` (an interviewer also needs a role that opens Daftar Ulang). The applicants' guide says that, once
accepted, they come to school with the card and the original documents.

---

## D-164 — Rewrite on Laravel 13 with FrankenPHP, PostgreSQL 18 and Valkey; no deadline (2026-12-17)
Status: accepted (owner, 2026-12-17; interview round 4, R4-1…R4-3, R4-15). Supersedes D-001, D-002, D-006, D-007,
D-016, D-030, D-069, D-113 (MySQL tuning, test runner), D-132 (the CodeIgniter 4 backend and in-house adapter), D-134
(deadline) and D-140; changes D-017 (mPDF approved). Keeps D-135, D-136, D-137, D-138 and D-114. Changed by D-267
(PHP 8.6, TypeScript 7, Oxlint).
Context: The CodeIgniter 4 + React/Inertia overhaul reached stage 15 on `react` (PRs #64–#85). The owner decided a
total rewrite on a new stack so SPMB can serve many schools from one application (D-165). Nothing goes live until
the whole system is finished and tested; no data is moved from the old system.
Decision:
- **Backend**: Laravel 13 (13.48+), PHP 8.5 (CI also runs a non-blocking job on PHP 8.6, released 2026-11-19; the
  stack moves later by a decision). FrankenPHP 1.14 + Laravel Octane 2.28 in worker mode; Caddy's automatic HTTPS is
  off because Cloudflare Tunnel terminates TLS. Laravel Horizon for queues.
- **Data**: PostgreSQL 18 (move to 19 after 19.2; 19.0 came out on 2026-11-19). Valkey 9 for cache, sessions,
  queues, locks and rate limits (not Redis 8: its AGPL/RSAL/SSPL licence breaks the licence rule).
- **Frontend**: Node 26 LTS (Inertia SSR server), React 19, TypeScript 6 strict (stays on 6.0.x until
  typescript-eslint supports 7; 7.0 exists), Inertia 3 (`inertiajs/inertia-laravel` 3.8, `@inertiajs/react` 3) with SSR
  for public pages, Vite 8, Tailwind CSS v4, shadcn studio + Hugeicons Pro adapted from `pro/` (D-136), Laravel
  Wayfinder (typed routes), spatie/laravel-data + spatie/typescript-transformer (page props typed from one PHP source).
- **Staff auth**: Laravel Fortify (password, TOTP 2FA, recovery codes) + passkeys (spatie/laravel-passkeys) +
  spatie/laravel-permission. Module switches: Laravel Pennant. XLSX: OpenSpout. AI assistant: Prism (several
  providers with failover). QR codes: chillerlan/php-qrcode (MIT) stays.
- **Quality**: Pest 5 (unit, feature, browser), Larastan at the max level, Pint, Rector, ESLint, Prettier, Vitest,
  Playwright.
- **Licences**: every dependency MIT, BSD, Apache-2.0 or ISC, except mPDF (GPL-2.0-only), approved by the owner on
  2026-12-17 because SPMB is offered as a service and never distributed, and PostgreSQL (PostgreSQL licence,
  permissive). `THIRD_PARTY_NOTICES.md` is updated as packages land.
- **Pre-1.0 packages** (checked 2026-12-17: Wayfinder 0.1.x, Prism 0.10x) are pinned to their minor version and used
  behind small own interfaces (route helper, `AiClient`), so a breaking minor touches one file.
- **Legal**: UU PDP and legal documents are handled by the owner with a lawyer outside the repository; sessions write
  no legal documents. The technical safeguards stay: D-126/D-161 income rules, audit log, encryption, masking.
  External monitoring is skipped for now.
- No deadline: stages run in order until the system is complete (`docs/rewrite-plan.md`).
Consequences: Stage 1 replaces the old code in `main` with a Laravel 13 skeleton; the previous system is read only
from the `react` branch until it is deleted (D-173). React pages, language files, specs and art from `react` are
reused (D-171).
Versions live in `stack.env` (D-173).

## D-165 — One application for many schools: a database per school (2026-12-17)
Status: accepted (owner, 2026-12-17; R4-4; tenancy package and backup tool chosen in stage 0). Supersedes D-004 and
D-050 (one installation per school), D-079 (restic file backups for SPMB) and the storage location of D-036/D-043;
changes D-012, D-039, D-057, D-058 and D-111 (where the reference lists live) and D-015 (one audit log per school).
Context: SPMB will be sold to many schools. Children's data must stay apart per school, a school must be restorable
and exportable on its own, and a big school may later need its own database server.
Decision:
- One PostgreSQL cluster per environment holds three kinds of database:
  - `spmb_central`: schools, domains, plans, subscriptions, subscription payments, platform admins, support-access
    grants, platform settings, provisioning log.
  - `spmb_reference`: shared read-only reference data (regions, the national SD/MI list of 177,422 schools); schools
    read it through a read-only role, never write it.
  - `spmb_s_<slug>`: one per school, holding everything of that school (settings, staff accounts, roles, applicants,
    documents, tests, scores, results, re-registration, interviews, payments, equipment, messages, audit log).
- Tenancy package: **spatie/laravel-multitenancy 4.x** (MIT, Laravel 13). Compared with stancl/tenancy 3.10 in
  `docs/rewrite-plan.md` §3: spatie's explicit "switch tasks" fit a database-per-school design whose databases SPMB
  creates itself from a template; stancl's v4 is not stable yet and v3 relies on cache tags. SPMB adds its own tasks
  where spatie has none (storage prefix, Pennant scope, Horizon tags, locale and time zone).
- The school is resolved from the request host (`domains` in central). Per school: database connection switch, cache
  and Valkey key prefix, storage prefix in R2/S3 (`schools/<school uuid>/…`), queue jobs carry the school id, Horizon
  tags jobs by school, the scheduler loops over active schools, Octane resets all school state after each request.
- Provisioning from the central panel: create the database from a migrated template database (seconds), run pending
  tenant migrations, load a preset (D-169), invite the school's Super Admin by email.
- Deploys migrate every school database in parallel with a status per school; a school whose migration fails gets a
  maintenance page for that school only, while the others run.
- Backups: **pgBackRest** (MIT) archives the cluster's WAL to R2 for point-in-time recovery (chosen over WAL-G: it
  supports PostgreSQL 18/19 explicitly and handles R2's 429 answers); a nightly `pg_dump` per school database to R2
  for a single-school restore and for the export when a school leaves; a monthly restore drill.
- Tenant leak tests in CI: automated tests that try to read another school's data (queries, files, cache, queue jobs,
  sessions, Octane state) must fail.
- The connection settings of a school live in central (host, port, database), so a big school can move to its own
  cluster later without code changes.
Consequences: Every query of school data runs on the `tenant` connection; central and reference models name their own
connections. The audit log, settings and roles are per school. Reference lists are imported once per environment,
not per school.

## D-166 — Domains: central `portalspmb.com`, each school on its own domain (2026-12-17)
Status: accepted (owner, 2026-12-17; R4-5). Supersedes D-056 (go-live as soon as possible) and the server parts of
D-065; the first client's domain of D-065 stays.
Context: Schools want their own address; subdomains of a shared domain were rejected.
Decision:
- The central app answers on `portalspmb.com`: a public landing page and the platform admin sign-in.
- Each school uses its own domain. The owner buys it, adds it to the same Cloudflare account and points it to the
  SPMB app (tunnel ingress). The central panel stores the domain per school and offers a guided checklist plus
  optional automation through a scoped Cloudflare API token (DNS record to the tunnel, tunnel ingress hostname) and a
  status check (DNS resolves, HTTPS answers, the school is found). Cloudflare for SaaS is not needed.
- SMP NU Al Ma'ruf Kudus keeps `spmbsmpnualmarufkudus.web.id`, moved from the old server at go-live; the old server
  `spmb-prod` is not touched until then.
- Staging: `staging.portalspmb.com` (central) and `staging-<school>.portalspmb.com` for two or three demo schools
  (one level deep, so Cloudflare's universal certificate covers them), all behind Cloudflare Access.
Consequences: The Cloudflare token is a platform secret (server env, F-005) limited to DNS edit and tunnel config of
the account. Unknown hosts answer a neutral "school not found" page without revealing which schools exist.

## D-167 — Accounts and roles in a multi-school system; support access (2026-12-17)
Status: accepted (owner, 2026-12-17; R4-6). Changes D-014, D-021, D-022, D-024, D-101, D-110 (who manages AI
connections), D-130 and D-131 (Super Admin belongs to the school) and D-157 (who connects WhatsApp); keeps D-008,
D-034 and D-052.
Decision:
- One account belongs to one school (no account across schools). There is no foundation (yayasan) level for now; the
  central `schools` table keeps an optional `group_id` so a foundation can be added later without moving data.
- **Platform Admin** (Arumi Studios) accounts live in `spmb_central` and see no children's data by default: the
  platform panel shows schools, domains, plans, subscriptions, payments, usage counts and health, never applicants.
- Each school has its own **Super Admin** (a school account, made at provisioning by invitation) and the school roles
  of D-130 (Admin Sekolah, Panitia, Bendahara, Pimpinan, Petugas Perlengkapan, Petugas Tes; per-user interview
  permissions) inside its own database, with spatie/laravel-permission. Checks stay permission-based (D-014); roles
  are seeded per school from code and a role editor stays deferred.
- Applicants have no account (D-008): registration number + birth date, private link or card token.
- **Support access**: the school's Super Admin switches on "Izinkan akses dukungan" with an end time (at most 7 days,
  setting). While it is on, a Platform Admin can enter that school through a signed, one-time hand-over link (valid
  60 seconds, bound to the admin and the school) that signs them in as a marked support user with the permissions of
  the grant; every action is written to the school's audit log with the support marker, and the school sees active and
  past support sessions. Ending the grant ends the sessions.
- Server and technical facts (D-101) move to the platform panel; a school's Super Admin sees only its own limits and
  usage.
Consequences: D-131 stays for the source code, servers and backups; the school now holds its own Super Admin account
(an app account, not technical access).

## D-168 — Subscriptions with manual payments (2026-12-17)
Status: accepted (owner, 2026-12-17; R4-7). New; payment gateways stay out (FR-PLT-10).
Decision:
- **Plans** are defined in the central panel: name, price, billing period, and limits (allowed modules, applicant
  quota per academic year, staff accounts, WhatsApp messages per month, storage, allowed PDF engines, AI answers per
  day, custom domain count). Nothing about plans is hard-coded; limits are a typed list in code with defaults, values
  in the database.
- **Subscription** per school: plan, start and end date, status lifecycle trial → active → grace → read_only →
  suspended → archived (→ export and deletion on request). Trial length, grace days, read-only days and the reminder
  schedule are platform settings.
- **Manual payment**: the school uploads a transfer proof, or the Platform Admin records a payment; the Platform Admin
  confirms it; invoice and receipt PDFs from the platform's own identity (platform settings); reminders by email and
  WhatsApp before expiry.
- **Never cut a school off during an open registration wave**: a status change that would limit a school while one
  of its waves is open waits in grace until the wave closes (platform setting, default on).
- read_only: staff can sign in, read and export; nothing new is written and public registration is closed with a
  plain message. suspended: public pages show a neutral notice; staff see the subscription page only.
Consequences: Limits are checked in one place (`PlanLimits`), both in the UI (hidden or disabled with a reason) and
on the server.

## D-169 — Flexibility per school in four layers; presets; a settings catalogue (2026-12-17)
Status: accepted (owner, 2026-12-17; R4-8). Changes D-013 (time zone per school), D-020/D-025/D-033/D-139/D-147
(modules per school), D-031/D-049/D-117 (number format as a strategy), D-037/D-048/D-120/D-145 (form fields as data),
D-054 and D-153 (client packs become presets).
Context: SMP NU Al Ma'ruf Kudus is one way of using SPMB, not the shape of the system.
Decision:
- Never `if school == …` in code, tests or templates. What differs between schools comes from four layers:
  1. **Settings per school**: identity, branding, time zone (WIB/WITA/WIT), languages, waves, quotas, number format,
     classes and statements, document list, score components, fees, equipment, message templates, email sender,
     Fonnte token and device, PDF engine per document type, and the rest of the catalogue.
  2. **Forms and flows as data**: a typed form builder (fields on/off/required/order, steps) and flow switches
     (whether there is a test, an interview, payment, re-registration).
  3. **Modules per school**: Pennant features scoped to the school, limited by the plan; a module that is off has
     no routes (404), menus, jobs or guide sections (D-147 rule kept).
  4. **Strategies** for rules that really differ (selection/ranking, score formula, fee rules, registration number
     format): an interface with implementations chosen in settings; a new rule is a new implementation available to
     every school.
- **Presets**: a new school starts from a preset (settings, form, flows, modules, document types, lists, templates).
  The first preset is "SMP NU Al Ma'ruf", built from `clients/smp-nu-al-maruf-kudus/` (`setup.json`, branding,
  Kelas Tahfidz with "siap mondok", statements, number format `{YY}{G}{K}{NNN}`); a neutral "Umum" preset is the
  default.
- `docs/rewrite-plan.md` §5 holds the catalogue of every setting with its default and scope (platform, plan,
  school); a setting is added to the catalogue in the same PR that adds it.
Consequences: Tests run the same features under at least two presets ("Umum" and "SMP NU Al Ma'ruf").

## D-170 — PDFs: one renderer interface, three engines, one HTML template per document (2026-12-17)
Status: accepted (owner, 2026-12-17; R4-9; browser engine chosen in stage 0). Supersedes D-030 and the PDF part of
D-007; keeps the card layout of D-041 and "PDFs stay Indonesian" of D-109.
Decision:
- One `PdfRenderer` interface with drivers: **Gotenberg** (Chromium in its own container, 9.x), **mPDF** (in the app,
  GPL-2.0-only approved by D-164) and a **browser engine**: **pdfmake with html-to-pdfmake** (both MIT). Of the three
  candidates only pdfmake can take the shared HTML template (html-to-pdfmake turns the HTML subset into a pdfmake
  document); jsPDF draws HTML through a canvas and @react-pdf/renderer needs its own component tree. None of them
  shapes Arabic; PDFs are Indonesian only (D-109).
- One HTML template per document (card, attendance sheet, proofs, receipts, invoices, reports), written in a CSS
  subset all engines render: block flow and tables, no flex or grid; fonts embedded; A4 (and F4 where a document asks).
  A test renders each template with every engine.
- The engine is chosen per document type in the school panel (school default); the plan limits which engines are
  allowed. A fallback chain is used when an engine fails (e.g. Gotenberg → mPDF).
- Bulk generation, email attachments and archived proofs always render on the server (Gotenberg or mPDF), never in
  the browser. PDF.js (Apache-2.0) is used only to view PDFs in the browser.

## D-171 — Feature scope: parity with `react` first, then the cancelled stages (2026-12-17)
Status: accepted (owner, 2026-12-17; R4-1, R4-10). Supersedes D-139 and D-154 (no switch; stages 16–19 of the
overhaul cancelled), D-144's data move and every D-145…D-163 detail that is specific to CodeIgniter (spark commands,
filters, session CSRF, `spmb tasks`/`spmb pesan` timers, `getPost` JSON copy); the behaviour those decisions describe
stays the specification.
Decision:
- Everything decided in D-115…D-163 and built on `react` stages 1–15 is rebuilt on the new stack first: public site
  with SSR in Indonesian, English and Arabic with RTL (D-109), registration in five steps, applicant access and card,
  staff registrations, document review, Tes (rooms, calendar, sessions, scheduling, attendance with QR, PDFs), scores,
  announcements and results, WhatsApp through Fonnte (D-157…D-159: fake and Fonnte drivers, queue, webhook,
  ready-message fallback), re-registration and interview (D-160…D-163; income never in exports, proofs or WhatsApp),
  Situs admin, Asisten, Referensi, Riwayat, Statistik, Analitik, Panduan per role.
- Then the overhaul stages that were cancelled: payments (D-128, manual, Bendahara), equipment (D-129), reports.
- Reused from the read-only `react` branch (D-173): React pages and components (`resources/js`,
  `app/Modules/*/…tsx`; Inertia works the same, routes, forms and shared props are adapted), language files (ID/EN/AR), `docs/data-dictionary.md`
  (mapped to PostgreSQL), e2e scenarios as specs, Codex art in `public/assets` and `ai/`, guide texts.
- Not rebuilt: the HTML minifier of D-094 (React SSR output and Cloudflare compression make it unnecessary), the
  old-to-new data moves (no data is moved).
- UI text rules are unchanged (plain Indonesian, `spmb-copy`, `bahasa-indonesia-plain`).

## D-172 — Servers and deploy: `sigrak-1` for production, a shared staging server, images from CI (2026-12-17)
Status: accepted (owner, 2026-12-17; R4-11). Supersedes D-011, D-067, D-068, D-077 (for the new servers), D-112's
`spmb up` flow and D-153's host timers; keeps D-066's model (one compose stack per app and environment behind
Cloudflare Tunnel, Cockpit and cloudflared on the host) and D-076 (staging runs as production).
Decision:
- **Production**: `sigrak-1` — Ubuntu 26.04.1 LTS (Ubuntu Pro), KVM, 8 vCPU, 24 GB RAM (about 20 GB free), 5 GB swap,
  239 GB free on `/opt/apps`, Docker CE 29.10.1, Compose 5.8.1, Buildx, live-restore on, ufw on, SSH only through the
  Cloudflare tunnel (key only), cloudflared service, Cockpit on 127.0.0.1:9090, ports registry `/opt/apps/PORTS`. It
  already runs `sigrak-production` (16 containers, PostgreSQL with WAL archiving, port 8199), `milklife-produksi`
  (port 8103) and `sigrak-crowdsec`; its setup.sh ran on 2026-12-01.
- **Staging**: a separate shared server (8 cores, 12 GB RAM minimum, may change) that also hosts other apps'
  staging. Its details are unknown: the first server stage is a read-only pre-flight.
- Per environment, SPMB is its own compose project (`spmb-production`, `spmb-staging`) in `/opt/apps/spmb/<env>`
  with its own PostgreSQL 18, Valkey, FrankenPHP app, Horizon, scheduler, SSR (Node 26) and Gotenberg; memory and CPU
  limits on every container; one port from `/opt/apps/PORTS`; never restart Docker, never touch other apps.
- Images are built in CI from an exact commit and pushed to a private registry (GHCR); servers only pull (read-only
  registry token on the server). Health checks, two-step migrations (add first, remove in a later release), rollback
  to the previous image, `spmb check` (Fondasi check adapter) and a health endpoint.
- The server's secret file is `/opt/apps/spmb/<env>/app.env` (mode 600, never in git). Fondasi's app contract calls
  it `stack.env`; in SPMB that name is the versions file (D-173).
- Fondasi (F-052: a reference, adopted per app) is followed for the app contract, settings (F-005), storage S3/R2
  (F-006), Turnstile and server scripts, together with the server's existing conventions.
- Server stages in the plan: pre-flight (read-only) → staging stack → domains and tunnel ingress → backups and
  restore drill → production stack → first school (Al Ma'ruf) on its domain.

## D-173 — Repository, process and updates for the rewrite (2026-12-17)
Status: accepted (owner, 2026-12-17; R4-13, R4-16, R4-17, R4-18). Changes D-003 (dependency updates by Renovate,
still only under the Arumi Studios identity), D-029 and D-114 (parallel coordinator sessions, workflow mode, context limit); keeps
D-138.
Decision:
- One repository, `arumiforge/spmb`, worked from `main`. The previous system (CodeIgniter 4 + React, overhaul stages
  0–15) is not brought into `main` and gets no tag (R4-17): the `react` branch stays read-only as a temporary
  reference for reuse, and the owner deletes it after the last stage that reuses it (R20, `docs/rewrite-plan.md` §8).
  Rewrite stage 1 clears the older code still in `main`. `docs/`, `pro/`, `clients/` and `.claude/skills` stay; `ai/`
  is refreshed from `react`; skills are rewritten for the new stack in later stages.
- No trace of the past stack in the docs (R4-18): documents, logs and interview rounds of the previous system were
  removed in stage 0; this file keeps only the decisions in force, condensed, and lists the retired numbers.
- One stage per session (D-138). Inside a session the coordinator may run parallel sub-agents (D-114: at most 3 per
  wave, disjoint files), or switch to a workflow coordinator mode (multi-agent workflow) when a stage needs more
  fan-out; the same file-ownership rules apply. **The context of every job (session, sub-agent, workflow agent) is at
  most 250k tokens**: stages and sub-agent tasks are sized to fit, and a job that would not fit is split.
- Parallel coordinator sessions are allowed (as stages 14/15 were): each gets reserved D-numbers, a migration
  timestamp range and disjoint files from `docs/next-session.md`; only one of them edits permissions and shared config;
  each merges `origin/main` before its last push. Only Arumi Studios merges into `main`.
- **Updates**: Renovate, run by a scheduled GitHub Actions workflow under the Arumi Studios account (token of that
  account as a repository secret, git author `Arumi Studios <arumiforge@gmail.com>`), never the hosted Renovate app,
  so no bot becomes a contributor (D-003) and the commit policy passes. Weekly grouped PR for patch and minor updates,
  one PR per major; managers: Composer, npm, Dockerfiles and compose (with digests), GitHub Actions, and a regex
  manager for `stack.env` and versions in Dockerfiles. Renovate is AGPL-3.0 but only runs in CI; it is not part of
  SPMB.
- **Versions file** `stack.env` (PHP, Node, PostgreSQL, Valkey, FrankenPHP, Gotenberg) is read by the Dockerfiles, CI
  and the cloud setup script.
- **CI gates**: `composer audit`, `npm audit --omit=dev` (high and critical fail), Trivy image scan, Larastan, Pint,
  ESLint, Prettier, typecheck, Pest (parallel), Vitest, Playwright, tenant leak tests, commit policy.

## D-174 — Stack-aware Claude cloud setup (2026-12-17)
Status: accepted (owner, 2026-12-17; R4-14). Extends D-074.
Decision:
- The cloud environment keeps the one-line bootstrap that runs `spmb/.claude/cloud/setup.sh` from the checked-out
  branch. The script reads versions from `stack.env` and detects the stack:
  - `composer.json` requires `laravel/framework` → PHP (with pgsql, redis, intl, gd, zip, bcmath, pcntl, exif, xml,
    curl, mbstring), PostgreSQL from the PGDG apt repository, Valkey (official release tarball: Ubuntu 24.04 only
    packages Valkey 7.2), Node from NodeSource, the FrankenPHP static binary, then `composer install`, `npm ci`, build,
    `.env` with local values and the demo install.
  - otherwise (CodeIgniter 4, until rewrite stage 1) → the CI4 path unchanged (PHP 8.5, Node 24, MySQL tuned for
    tests, demo install), plus PostgreSQL, Valkey and FrankenPHP so a session can start the Laravel skeleton.
- PostgreSQL in a cloud session is tuned for throwaway tests (`fsync`, `synchronous_commit` and `full_page_writes`
  off, larger shared buffers), **never on a server**. Role `spmb` (CREATEDB) and databases `spmb_central`,
  `spmb_reference`, `spmb_template`, `spmb_test_reference`, `spmb_test_template` and `spmb_test_<n>` for each CPU
  (parallel test workers).
- `spmb-services` (written by the script) starts PostgreSQL, Valkey (and MySQL while it exists) again after an idle
  container.
Consequences: Every new session gets the right tools from the branch it starts on; the environment's own script field
stays a bootstrap (`docs/cloud-environment.md`).

## D-175 — pnpm, an image built in CI, all cores in use (2026-12-17)
Status: accepted (owner, 2026-12-17, during stage R1). Extends D-164 and D-172.
Context: The owner's server stack uses pnpm. The application image is built in CI and pulled from GHCR; the servers
only run containers. The application may use asynchronous work and several CPU cores.
Decision:
- **pnpm only, never npm**: the version is pinned in `package.json` (`"packageManager": "pnpm@x.y.z"`, 12.29.0 at
  R1) and `pnpm-lock.yaml` is the lock file. CI, the Dockerfile and the cloud setup script read that field, so one
  edit (or one Renovate PR) moves every place. `package-lock.json` is never committed.
- **Image**: the Dockerfile has a Composer stage, a `node:<NODE_VERSION>-alpine` stage that installs the pinned pnpm
  and runs `pnpm install --frozen-lockfile && pnpm run build`, and a FrankenPHP final stage. CI builds it, scans it
  (Trivy) and pushes `ghcr.io/arumiforge/spmb:<sha12>` from `main`; servers pull and run it and never build.
- **Cores and async**: Octane runs FrankenPHP workers per CPU by default (`OCTANE_WORKERS`, `--max-requests` 500);
  slow work goes to queued jobs on Valkey (several worker processes, Horizon from a later stage); tests run in
  parallel on every core (D-176).
Consequences: Skills, docs and CI say pnpm; a session that finds `npm` in a command replaces it.

## D-176 — Test databases: one central per worker, shared template, schools cloned on demand (2026-12-17)
Status: accepted (stage R1). Implements `docs/rewrite-plan.md` §9.2.
Decision:
- `TEST_DB_PREFIX` (environment or `.env`, default `spmb_test`; agent worktrees use `spmb_test_<label>`). Parallel
  worker n (`TEST_TOKEN`, 1 when not parallel) gets its own central database `<prefix>_<n>`, rebuilt once per worker
  process; all workers share `<prefix>_reference` (pending migrations only) and the tenant template
  `<prefix>_template`, rebuilt only when the hash of `database/migrations/tenant` (stored as the database comment)
  changes. School databases are `<prefix>_<n>_s_<slug>`, dropped at worker start and cloned from the template on
  demand; `school('a')` reuses school A (host `a.test`) and empties its tables at first use in each test.
- Missing databases are created by the tests themselves (role with `CREATEDB`); a PostgreSQL advisory lock per
  template stops parallel workers racing. A database flagged `IS_TEMPLATE` is unflagged before a rebuild.
- Each test runs inside a transaction on `central`; school databases hold real commits (isolation needs them).
- Valkey: prefix `spmb:test:<prefix>_<n>:` per worker, its own keys removed at start (SCAN + UNLINK), never FLUSHDB.
- `composer test` = Pest `--parallel` on all cores; `composer test:affected [-- base]` maps changed files to tests
  (shared ground such as `config/`, `routes/`, `app/Tenancy`, `database/migrations` runs the full suite);
  `composer test:isolation` runs `tests/Isolation`. A route-coverage test fails when a new route has no isolation
  case or central entry.

## D-177 — Composer in a cloud session: GitHub-only packages from git (2026-12-17)
Status: accepted (stage R1). Extends D-174.
Context: The network proxy of a Claude cloud session answers 403 to GitHub archive downloads (`api.github.com/…/
zipball`, `codeload.github.com`) but allows `git` over HTTPS. Composer falls back to a git clone for packages that
list a source, but a package that ships only a dist archive (`phpstan/phpstan`) cannot be installed, so
`composer install` fails on a fresh session.
Decision: `scripts/composer-seed-github.php` reads `composer.lock`, and for each package without a source whose dist
is a GitHub zipball it fetches the locked commit with git and writes the archive into Composer's file cache under the
key Composer looks up (`<name>/<sha1(url)>.zip`). `.claude/cloud/setup.sh` runs it before `composer install`; it is
harmless elsewhere (cached packages are skipped). CI and the image build download normally.
Consequences: A fresh cloud session installs without manual steps; when Composer changes its cache key the script
needs the same change (it fails loudly, the install then stops on that package).

## D-178 — Tenancy wiring: own `IdentifySchool` middleware, UUID v7 schools, template provisioning (2026-12-17)
Status: accepted (stage R1). Implements D-165 and `docs/rewrite-plan.md` §2–§3.
Decision:
- spatie/laravel-multitenancy 4 provides the current-school container and the switch tasks; the school is resolved by
  SPMB's global `IdentifySchool` middleware with `DomainSchoolFinder` (spatie's `tenant_finder` stays null because its
  lookup is skipped for console-run tests). Central hosts (`CENTRAL_DOMAINS`, default `localhost,127.0.0.1`) have no
  school; a host in central `domains` makes that school current; any other host gets a neutral 404 page "Sekolah tidak
  ditemukan" before any route runs. The school is forgotten before and after every request and on Octane's
  end-of-request events, so a worker never carries a school into the next request.
- `schools.id` is a UUID v7; `schools.status` is `text` + `CHECK` from the `SchoolStatus` enum; `schools.database_name`
  holds the database until `school_databases` (host/port per school) arrives with the central panel.
- Switch tasks: `SwitchSchoolDatabaseTask` (tenant connection → the school's database; without a school the tenant
  connection refuses to connect), `PrefixCacheTask` (Valkey prefix `spmb:<env>:` + cache prefix `<school uuid>:`, or
  `central:`), `PrefixStorageTask` (disk `school` rooted at `schools/<school uuid>/`), stubs `ScopePennantTask` and
  `SetLocaleAndTimezoneTask` (filled in R2/R3). Queued jobs are school-aware by default.
- `SchoolDatabaseManager` clones `CREATE DATABASE … TEMPLATE <template>` (names validated `^[a-z0-9_]+$`, quoted) and
  rebuilds the template when the tenant-migration hash changes. Commands: `spmb:install [--demo]` (central and
  reference migrations, template; demo schools `demo-satu` on `satu.localhost` and `demo-dua` on `dua.localhost`;
  idempotent), `spmb:school:create <slug> <name> --domain=…` (row, clone, migrate, domains, Super Admin invite stub for
  R5), `spmb:school:migrate [slug…]`.
- `/up` answers on central hosts without touching the database or Valkey (container health check). The internal
  `/_probe` route exists only in `local` and `testing`.
Open: suspended and archived schools are still served (subscription gate, R9); maintenance connection is derived from
`central` at runtime (a named `maintenance` connection can come with R2).

## D-179 — Image, CI and Renovate details (2026-12-17)
Status: accepted (stage R1). Implements D-173 and D-175.
Decision:
- Image `FROM dunglas/frankenphp:<FRANKENPHP_VERSION>-php<PHP_VERSION>` (1.14.1-php8.5 at R1) with pdo_pgsql, redis,
  intl, zip, gd, bcmath, pcntl, opcache, exif; Composer stage (no dev, authoritative class map), Node Alpine + pnpm
  assets stage, runtime as uid 1000 with code read-only (only `storage/` and `bootstrap/cache/` writable). Octane
  FrankenPHP worker mode on HTTP :8000 (no ACME); workers default to the CPUs the container is limited to
  (`OCTANE_WORKERS` overrides), `OCTANE_MAX_REQUESTS` 500; the entrypoint runs `php artisan optimize` at start
  (`SPMB_OPTIMIZE=false` skips it); HEALTHCHECK on `/up`.
- CI (`.github/workflows/ci.yml`): `versions` (reads `stack.env`), `lint`, `test` on PHP 8.5 plus a non-blocking PHP
  8.6 run (PostgreSQL 18 on tmpfs with fsync, synchronous commit and full-page writes turned off by `ALTER SYSTEM`,
  because service containers take no command; Valkey 9.2), `js` (pnpm build), `audit` (`composer audit`,
  `pnpm audit --prod --audit-level high`), `image` (buildx, `/up` smoke test with no database, Trivy HIGH/CRITICAL,
  unfixed ignored, `.trivyignore` entries need a reason and expiry), `publish` (only on `main`, pushes the scanned
  image as `ghcr.io/arumiforge/spmb:<sha12>`; the only job with `packages: write`). `commit-policy.yml` unchanged.
- Renovate (`.github/workflows/renovate.yml`, `renovate.json`): Mondays early morning WIB and on demand, token
  `RENOVATE_TOKEN` (fine-grained PAT of `arumiforge`, `arumiforge/spmb` only, Contents + Pull requests + Workflows
  read/write), author Arumi Studios, no dashboard issue; one weekly PR for non-major updates, one PR per major and per
  PHP minor (the stack moves by decision), Docker digests pinned, regex managers for `stack.env` and Dockerfile
  `ARG …_VERSION`, lock-file maintenance on the first Monday of the month; skips with a notice while the secret is
  missing.
- Local: `compose.dev.yaml` (app, PostgreSQL, Valkey), started with
  `docker compose --env-file stack.env --env-file .env -f compose.dev.yaml up --build`.

## D-183 — Settings store: typed catalogue, key/jsonb rows, environment first (2026-12-18)
Status: accepted (stage R2). Implements D-169 layer 1 and `docs/rewrite-plan.md` §5.
Decision:
- Settings are key/value rows with a `jsonb` value: platform settings in central `platform_settings`, school settings
  in each school database's `settings`. Only keys in `App\Platform\Settings\SettingsCatalogue` (type, default, scope,
  permission, secret flag) can be read or written; an unknown key or a wrong type fails with a clear message.
- A value is resolved in the order environment (read only, shown "Diatur oleh server") > stored > default. Environment
  names are mapped once in `config/spmb-settings.php` (so `config:cache` keeps working); the keys in `ENV_ONLY` are
  never stored.
- Secrets are encrypted with the app key and masked (last four characters) in every value that leaves the store.
- Contracts `SchoolSettings` and `PlatformSettings` (scoped, Octane-safe): school rows are cached per school and
  invalidated on write; platform rows are read once per request; the stores are flushed on every school switch.
  Each write dispatches `SettingChanged`, which the audit log records (D-184).
- Rows of §5 that are tables (classes, waves, forms, fees, templates, …) or Pennant features (`school.modules`) are
  not settings; they are listed in `SettingsCatalogue::EXCLUDED`. School settings are guarded by the permission named
  in the catalogue (registry keys); platform settings are for Platform Admin / Super Admin only.
Open: an `envOnly` flag on `SettingDefinition` could replace the `ENV_ONLY` list; `mail.sender_name`/`reply_to` fall
back to the school's name and email at send time (R7); `school.languages` must stay within `plan.languages` (checked
by the settings screen, R6); `platform.ai.providers` is one encrypted JSON value (R16 may split it).

## D-184 — Audit log: append-only, per school and central, actor carried into jobs (2026-12-18)
Status: accepted (stage R2). Implements the audit rule of D-165 and `docs/rewrite-plan.md` §6.
Decision:
- Audit rows are append-only: school data in the school's `audit_logs`, platform and plan changes in central
  `central_audit_logs` (nullable `school_id`). Updates and deletes are refused by the models (`AppendOnlyBuilder`) and
  by revoking UPDATE, DELETE and TRUNCATE from the application role (D-187).
- Models implement `Auditable` and use `AuditsChanges`: create, update, delete, force delete and restore write only
  the changed attributes. Encrypted, hashed, hidden or declared-sensitive attributes are logged as "diubah" (no
  value); excluded attributes (income, D-126/D-161) and timestamps are never logged. Other actions use `AuditLogger`.
- Each row records the actor (user, platform user, system, console command), request id, IP and browser. The actor
  comes from a scoped `AuditActorResolver` (Octane-safe); queued jobs carry the actor and request id in their payload.
Open: mass updates and raw queries are not audited (change audited data through models); `support_session_id` has no
foreign key until R5; a `Guest` actor type may replace `system('guest')` for public forms (R8); an `X-Request-Id`
response header needs middleware in `bootstrap/app.php` (R3's file).

## D-185 — Modules as providers, Pennant per school, plan limits at read time (2026-12-18)
Status: accepted (stage R2). Implements D-169 layer 3 and `docs/rewrite-plan.md` §5.2, §7.
Decision:
- A module is a service provider extending `ModuleServiceProvider` (key, label, permissions, menu, guide sections,
  routes, schedule), tagged `spmb.modules` and collected by `ModuleRegistry`, which validates keys and that every
  permission is in `PermissionRegistry`. Core modules (`pengaturan`, `pengguna`, `profil`, `panduan`, `riwayat`) are
  always on.
- A switchable module is the Pennant feature `module:<key>` in the school's `features` table, scope = school UUID
  (`ScopePennantTask`); the stored value is the school's choice, default on.
- Central `plans` and `plan_limits` (jsonb values keyed by `PlanLimitKey`; a missing row uses the default, null = no
  limit) cap the school at read time: a module outside `plan.modules` reads as off without rewriting data, and
  enabling it is refused. `PlanLimits` answers `limit`, `allows`, `assertAllows`, `allowsModule`.
- Code checks a module only through `ModuleManager` or the `module:<key>` route middleware (404 when off), never raw
  `Feature::active()`. Routes load in a `web` + `module:<key>` group; scheduled work uses `forEachSchool()`, which runs
  only for schools where the module is on; menus and guide sections of an off module are hidden.
Open: Pennant writes a row on the first read; a scoped `PlanLimits` can be stale in a long job; subscriptions and plan
assignment screens come in R5/R9.

## D-186 — Preset file format (2026-12-18)
Status: accepted (stage R2). Implements the presets of `docs/rewrite-plan.md` §5 and D-165 (no school hard-coded).
Decision:
- A preset is `database/presets/<name>/preset.json`, format version 1: keys `version`, `settings`, optional `modules`,
  `document_types`, `lists`, `templates`; unknown keys are refused. Repository presets are neutral (`umum`, `demo`);
  client content comes in R8.
- `settings` may hold only school-scope keys of the `SettingsCatalogue`; platform, env-only, excluded and secret keys
  are refused. Values are validated against the catalogue before anything is written.
- `PresetApplier::check()` validates the file, the modules and the plan for every target school before any write.
  `apply()` adds only missing settings by default; `--overwrite` lets the file win; equal values are never rewritten
  (idempotent, no audit rows).
- `modules` absent: modules are left alone. Present: it is the list of modules on. Default mode syncs them only when
  the school's audit log has no `school.modules` entry yet; `--overwrite` always syncs. The plan still caps them.
- One tenant transaction per school under `AuditActor::console('spmb:preset:apply')`; a missing webhook secret is
  generated (40 characters). `document_types`, `lists` and `templates` are shape-checked and reported as "not
  applied yet" until their stages (R8, R19).
- Commands: `spmb:preset:apply {preset} --school=… | --all [--overwrite] [--dry-run]`,
  `spmb:school:create --preset=<name|path>`; `spmb:install --demo` applies `demo` to the demo schools.
Open: no default preset on `school:create`; a dry run may let Pennant store module defaults; presets hold no secrets;
the `fake` message driver in `demo` is for demo schools only.

## D-187 — PostgreSQL schema conventions (2026-12-18)
Status: accepted (stage R2). Implements `docs/rewrite-plan.md` §6.1.
Decision:
- Every database (central, reference, each school, templates) is created UTF-8 with the builtin `C.UTF-8` locale from
  `template0` (`SchoolDatabaseManager::CREATE_OPTIONS`, cloud setup); SQL_ASCII rejects non-ASCII text inside jsonb.
- Enums are `text` with a CHECK constraint `<table>_<column>_check` built by `App\Support\Database\EnumCheck` from a
  backed enum; no native PostgreSQL enums.
- Append-only tables revoke UPDATE, DELETE and TRUNCATE from the application role (`DB_APP_ROLE`) via
  `App\Support\Database\AppendOnly`; migrations and maintenance run on the owner (`maintenance` connection).
- Translated text: tables kept from the old app keep `<col>`, `<col>_en`, `<col>_ar` text columns (Indonesian in the
  base column); new tables use one `jsonb` column `{id, en, ar}` cast with `App\Support\Casts\Translations` (`id`
  required, other languages fall back to `id`).
- Types: `uuid`, `text`, `jsonb`, `timestamptz`, `boolean`, `numeric`; described table by table in
  `docs/data-dictionary.md`.
- Primary keys: `id()` is `bigserial` on PostgreSQL (Laravel); the audit logs use `GENERATED ALWAYS AS IDENTITY`.
  Tables from the Laravel scaffold (`users`, `password_reset_tokens`, `failed_jobs`, `job_batches`, Pennant's
  `features`) keep `varchar(255)` as an accepted exception to the text rule.
- The named `maintenance` connection (owner role, central database) closes the open point of D-178.

## D-198 — Monitoring through SIGRAK's ops panels, set up in S2 (2026-12-18)
Status: accepted (owner, 2026-12-18; round 5, R5-1). Changes D-164 ("external monitoring is skipped for now").
Decision:
- SPMB uses SIGRAK's ops panels on `sigrak-1` as described in `docs/reference/app-on-sigrak-servers.md` §10:
  GlitchTip (own organization `spmb`, projects `spmb-server` and `spmb-browser`, own DSNs and alert rules), Uptime
  Kuma (monitor group `spmb`, HTTP monitor on the public `/up`), Netdata (sees the `spmb-*` containers). PgHero,
  Portainer and Backrest are not shared; SPMB keeps its own backups (D-165).
- Error reports carry no personal data: `sentry/sentry-laravel` (MIT) with `send_default_pii` false, no request
  bodies, no SQL bindings, a `before_send` that removes names, NIK/NISN/KK, email, phone, IP, cookies, tokens and
  form contents; browser errors go through an app route (`POST /errors`, throttled) that strips the same and forwards.
  Never a `sigrak-*` network; on `sigrak-1` only the dedicated `spmb-ops-ingest` network.
- Built in stage S2 with the staging stack, before any school goes live.

## D-199 — Server runtime rules adapted from SIGRAK; Debian image base (2026-12-18)
Status: accepted (owner, 2026-12-18; round 5, R5-2, R5-5, R5-7). Extends D-172 and D-179.
Decision:
- `docs/reference/app-on-sigrak-servers.md` is the server guide for S2–S6, with these SPMB differences: Valkey 9 (not
  Redis 8, D-164); server secrets in `/opt/apps/spmb/<env>/app.env` (mode 600), because `stack.env` is the versions file
  in git (D-173); central, reference and one database per school with pgBackRest WAL to R2 plus nightly per-school
  dumps (D-165) in SPMB's own bucket; the app runs in UTC with a time zone per school (D-169); extra `ssr` and
  `gotenberg` containers (plan §10.1).
- Adopted as written: image built in CI and pulled from GHCR, tag = 12 commit characters, manual `deploy.sh` with
  rollback and a backup before every production deploy (its migrate step covers central and every school), no server
  credentials in CI, everything under `/opt/apps/spmb/`, a port from `/opt/apps/PORTS` (ports 8100–8199 from the top),
  loopback-only published ports, own compose project, network, volumes, database and Valkey containers, health checks,
  json-file logs 10 MB × 5, memory limits on every service, `check-app` for the server's `check.sh`.
- **Users first**: `web`, PostgreSQL and Valkey have no CPU limit; `horizon` and `scheduler` keep a CPU limit and
  `cpu_shares: 512`; deadline jobs on a `high` queue, bulk work on `low`, Horizon `waits` alerts.
- **Fixed web workers**: `OCTANE_WORKERS` (default 4, start with 2–4 on `sigrak-1`), not one per host core; `auto`
  stays available and counts the container's CPU limit.
- **Two Valkey instances** in S2: queues and sessions (persistent, `noeviction`) and cache (no persistence,
  `allkeys-lru`).
- **Read-only containers**: `read_only`, tmpfs for `/tmp`, `bootstrap/cache`, `storage/framework` and `storage/logs`,
  `cap_drop: ALL`, `no-new-privileges`; caches are rebuilt from `app.env` at every start. One image, the role is the
  command: `web` (default), `horizon`, `scheduler`, `migrate` (`docker/entrypoint.sh`). Trusted proxies on, since the
  app is reached only through cloudflared on loopback.
- CI rebuilds and rescans `main` weekly (Mondays 03:41 WIB); Renovate pins GitHub Actions to commit SHAs.
- The image stays on the Debian-based FrankenPHP tag (not Alpine); Trivy findings in Debian packages are handled by the
  package upgrade in the base stage (D-179).

## D-200 — Agent working rules adapted from SIGRAK's light rules (2026-12-18)
Status: accepted (owner, 2026-12-18; round 5, R5-3, R5-4, R5-6). Changes D-173 (context limit) and the language
rule for chat replies; keeps D-114, D-138 and the rest of D-173.
Decision:
- **Token limits**: the coordinator session stays under 200K tokens (`.claude/settings.json` auto-compacts at 200K;
  at about 160K with more than a small step left: commit, push, hand off in `docs/next-session.md`); every sub-agent
  run stays under 150K (at about 120K with work left it commits and reports what is left).
- **Chat replies to the owner** in short, plain Indonesian. Repository text (docs, code, comments, commits, PRs) stays
  English; UI text stays Indonesian.
- **Protections in `.claude/`**: `settings.json` turns attribution off (`attribution`, `includeCoAuthoredBy`) and
  denies pushes to `main` and force pushes; a SessionStart hook sets the Arumi Studios identity and `.githooks`. The
  commit-msg hook and the commit-policy CI check stay.
- **Sub-agents** use the `worker` agent (`.claude/agents/worker.md`: the coordinator's model at high effort), not
  agents on a smaller model.
- **No independent reviewer step**: CI and tests are enough (R5-6).
- **PR footer**: a cloud session's network proxy appends a "Generated by Claude Code" footer to every PR body it
  saves, and saving again adds it back. Sessions write bodies without it, read the saved body back and tell the owner,
  who removes it by hand on GitHub before merging.
- Not adopted from the light rules: a separate decisions file, rewriting decisions in place, dropping progress and
  hand-off files, or dropping the commit hook and CI check; SPMB's process stays.

## D-201 — PHP 8.6 and PostgreSQL 19 only once stable (2026-12-18)
Status: accepted (owner, 2026-12-18). Refines D-164 (PHP 8.6 "later by a decision", PostgreSQL 19 "after 19.2").
The PHP part is changed by D-267 (PHP 8.6 now); the PostgreSQL part stays.
Decision:
- The stack moves to **PHP 8.6** once PHP 8.6.2 is released and the FrankenPHP image has a `php8.6` tag, provided the
  non-blocking PHP 8.6 CI job is green; it moves to **PostgreSQL 19** once 19.2 is released.
- Until then `renovate.json` holds both (`allowedVersions` on `php` 8.0–8.5 and `postgres` 10–18); Renovate PRs that
  propose them are closed. When a threshold is reached, a short session removes the rule, lets Renovate open the
  update, reads the upgrade notes and merges after CI is green.

## D-202 — Dependency Dashboard, Node in its own PR, a weekly report session (2026-12-18)
Status: accepted (owner, 2026-12-18). Changes D-173 ("dashboard issue off") and D-179.
Context: The first weekly Renovate PR showed only Node's release notes: they filled the PR body limit, so the notes of
Laravel and the other packages were cut. Nobody read the notes to see what SPMB should adopt or adjust.
Decision:
- **Dependency Dashboard on**: one GitHub issue "Dependency Dashboard", opened by the Renovate run under the
  `arumiforge` account (no bot contributor), lists open, pending and held updates; ticking a box makes the next run
  create or rebase that PR.
- **Node in its own PR** ("Node runtime"), like PHP, so the weekly group PR has room for the package release notes.
- **Weekly report session**: a scheduled Claude cloud session every Monday 05:37 WIB (after the Renovate run at 03:17
  WIB) reads the open Renovate PRs, their release notes and CI, and reports to the owner: what is new, what SPMB
  could adopt (new features, deprecations, upgrade guides), what breaks, and which PRs are ready to merge. It only
  reports: no pushes, merges, comments or issues. Adjustments it finds become work for a normal session. (D-267: it may
  also prepare one adjustment PR, never merge.)

## D-203 — Server page and setup checklists in the multi-school system (2026-12-18)
Status: accepted (owner, 2026-12-18; R6-2, R6-3). Changes the school-side server page of the previous system (D-112).
Decision:
- The "Kondisi server" page moves to the central panel for Platform Admin only (stage R7): versions, services, queues,
  backups, disk and the migration status per school. School staff see nothing technical about the server.
- The school dashboard keeps a setup checklist for the school's Super Admin; its items come from the settings
  catalogue and the preset (stage R8: identity, branding, academic year, waves, documents, form, staff accounts), each
  linking to the page that completes it.
- The central panel gets a provisioning checklist per school (stage R7: database, preset, domain and DNS, Super Admin
  invitation, subscription), next to the provisioning log.

## D-204 — Art and UI patterns carried over for every school (2026-12-18)
Status: accepted (owner, 2026-12-18; R6-4, R6-5). Refines D-135/D-141 and D-169.
Decision:
- The default Codex art is neutral, usable by any school: colours come from the school's brand tokens (`--art-*`,
  D-141). Art made for one school (local motifs, a regional Asisten picture) is not a default: it becomes an asset of
  that school's preset and can be chosen in branding. New briefs in `ai/` are written for the neutral set unless a
  preset asks.
- The UI patterns of the previous system carry over unchanged into the R3 kits and `spmb-ui`: folding cards and
  settings sections (D-100), one column with the "Isi halaman" rail (D-102), the numbered stepper and the home
  timeline (D-107, D-108).

## D-205 — Guides, scenarios and demo data reused; no feature dropped (2026-12-18)
Status: accepted (owner, 2026-12-18; R6-6…R6-8). Refines D-171.
Decision:
- The guides (`/panduan`) and e2e scenarios of `react` are the base for each module's stage: texts and scenarios are
  kept, with school names, numbers, domains and formats replaced by values from settings (never hard-coded, D-169).
- The demo data of the previous system, including the complete applicant "Contoh Lengkap" (D-108), goes into the
  `demo` preset with invented values only.
- No feature of the previous system is dropped: everything is rebuilt per D-171 and the stage table.
- The old session branches whose commits are all in `react` (`igi/gifted-davinci-j917i9`,
  `igi/dreamy-babbage-f2pzav`, `pw/eager-archimedes-s119yf`, `art/codex-20261125-tombol-seni`,
  `nty/vigilant-wozniak-lvnhku`, `pw/zealous-albattani-2rz2z1`) are deleted now by the owner; `react` stays until R20.

## D-188 — Server-side rendering per route, with a browser fallback (2026-12-18)
Status: accepted (stage R3). Applies D-142.
Decision:
- Only routes with the `ssr` middleware render on the server: the public pages, which `PublicRoute` registers. Staff
  pages render in the browser. SSR is switched on per request (`HttpGateway::disable()` by default in
  `bootstrap/app.php`).
- The SSR call times out after `INERTIA_SSR_TIMEOUT` (1.5 s). On a timeout or an SSR error the page renders in the
  browser; SSR errors never reach the visitor.
- Development runs the bundle in an `ssr` service in `compose.dev.yaml` (port 13714). The production SSR container is
  added with the deploy stage; the app image today carries only `public/build`.

## D-189 — Public pages in three languages; translations per page (2026-12-18)
Status: accepted (stage R3). Applies D-109.
Decision:
- Every public page is registered with `PublicRoute::get()` as `/x`, `/en/x` and `/ar/x`, named `x`, `en.x` and
  `ar.x`. Slugs stay Indonesian. `locale:<code>` sets the language; a language the school has switched off answers
  302 to the Indonesian page. Pages carry hreflang links; Arabic pages are `dir="rtl"` with Noto Sans Arabic.
- Pages get only the translation groups they declare (`lang:Group,…` middleware) plus `App` and `Kit`. Indonesian is
  the base and other languages overlay it; Indonesian pages never fall back to English. Kit texts in Indonesian stay in
  `kit-text.ts`.
- Numbers and dates use Western digits in every language (`formatNumber`/`formatDate`, `-u-nu-latn`). Layouts use
  logical classes only (ESLint enforces it).
- The language bar ("Lanjutkan dalam bahasa …") is client-only and never redirects.

## D-190 — Shared props defined by laravel-data classes, types generated (2026-12-18)
Status: accepted (stage R3).
Decision:
- Shared Inertia props are defined only by the data classes in `app/Http/Data` (`SharedPropsData` and the classes
  inside it). `composer types` (`typescript:transform`, formatted by Prettier) writes
  `resources/js/types/generated.d.ts`, which is committed; CI fails when the file is out of date.
- `resources/js/types/index.ts` derives `SharedProps` from the generated type, so a server change that the frontend
  does not follow fails the type check.
- Shared props are closures computed per request (safe under Octane). Until R5 `auth.user` is null and `can`/`menu`
  are empty; school branding, enabled languages and features are stubs until R2's settings land.

## D-191 — Wayfinder output is generated, not committed; Inertia pinned to 3.11 (2026-12-18)
Status: accepted (stage R3). Applies D-175.
Decision:
- `php artisan wayfinder:generate --with-form` writes `resources/js/{actions,routes,wayfinder}`; these folders are
  gitignored. CI generates them in the js job; the image generates them in the PHP vendor stage and the assets stage
  copies `resources/js` from there (the assets stage has no PHP; build with `SKIP_WAYFINDER=1`).
- Pages import `@/routes/…` and `@/actions/…` directly. `resources/js/lib/route.ts` adds only what Wayfinder lacks
  (`href`, `localized(target, locale)`, `unlocalized`, `isCurrent`) and never imports generated code.
- `@inertiajs/react` and `@inertiajs/core` are pinned to `~3.11.0`: pnpm's minimum release age rejected 3.12.0 when it
  was a day old. The Dependency Dashboard (D-202) lifts the pin once it is old enough; no `pnpm-workspace.yaml`
  exclude list is kept.

## D-192 — Kits, icons and art in the R3 foundation (2026-12-18)
Status: accepted (stage R3). Applies D-136, D-204.
Decision:
- The kits live in `resources/js/components/spmb` with their styles in `resources/css/kits.css`: DataTable (cards on
  phones), FoldingCard, SettingsSection, FoldingControls (D-100), PageLayout with the "Isi halaman" rail (D-102),
  Stepper (D-107) and Timeline (D-108). `komponen.css` from the CI4 views is removed.
- Icons are Hugeicons only (`pnpm icons` from `pro/hugeicons`); the Lucide and Simple Icons lists are gone from
  `resources/icons.json`.
- Error pages (403, 404, 419, 429, 500, 503) on school hosts are the Inertia `Error` page with "Baca Panduan" linking
  to `urls.guide`; JSON requests, central or unknown hosts and a debug 500 keep Laravel's own answers.
- D-204 audit: the `*-hijau.webp` paintings, `hero-beranda-santri*`, the kawung/khatam patterns, the tumpal and mega
  mendung dividers and `tombol-ornamen.svg` are school-flavoured. They stay in place until R8 moves them into a school
  preset; the default pages use only the neutral `art/placeholder.svg` and token-based `art.css`.

## D-193 — PDF fonts and the CSS subset (2026-12-18)
Status: accepted (stage R4). Refines D-170.
Decision:
- One font family on every engine: DejaVu Sans (regular, bold, oblique, bold oblique; Bitstream Vera licence,
  `resources/pdf/fonts/`), so the three engines produce the same text and cover Latin and basic Arabic glyphs.
  Gotenberg receives the four TTF files with the HTML (font URLs rewritten to bare names); mPDF reads only
  `resources/pdf/fonts` with `dejavusans` as its only font (auto script and language off); the browser engine gets
  them as base64 in its payload (the oblique files only when the document uses italics).
- Templates use the subset in `resources/pdf/base.css`: block layout, tables, borders, padding, font size and weight,
  text alignment, page breaks. No flex, no grid, no web fonts, no remote images. Paper sizes A4 and F4 (215 × 330 mm),
  portrait or landscape, margins in millimetres from `PdfOptions`.
- mPDF ignores the `size` of `@page` (it clamped F4 landscape); the driver strips it and passes the format itself.
- New CSS in `base.css` must be mirrored in `resources/js/pdf/render.js` (the pdfmake mapping).

## D-194 — PdfRenderer API, engine resolver and fallback (2026-12-18)
Status: accepted (stage R4). Refines D-170.
Decision:
- `App\Pdf\Contracts\PdfRenderer::render(PdfDocument, PdfContext = Download): PdfOutput` (bound to `PdfManager`).
  `PdfDocument` holds the document type (`card`, `attendance`, `proof`, `receipt`, `invoice`, `report`, …), a Blade
  view under `resources/pdf`, its data, a file name and `PdfOptions`. Contexts: Download, Bulk, Email, Archive.
- `EngineResolver::chain()` = the engine chosen for the document type, then the fallback list (default
  gotenberg → mpdf), without duplicates, filtered by the plan's allowed engines. The browser engine only for
  Download; Bulk, Email and Archive always use a server engine.
- A failing driver throws `PdfEngineFailed`; the manager logs a warning and tries the next engine; when all fail it
  throws with the list of engines tried. Failure messages never contain document data.
- Settings stub until R2's settings store: `App\Pdf\Settings\ConfigEngineSettings` reads `config/pdf.php`
  (`default_engine`, `engines`, `fallback`, `allowed_engines`). R5 replaces the binding of `EngineSettings` with the
  settings `pdf.engine.<document>`, `pdf.fallback`, `plan.pdf_engines` and `platform.pdf.gotenberg_url` (env wins).
- An empty Gotenberg URL means the engine is unavailable and the chain falls back to mPDF; cloud sessions set it
  empty on purpose (no Gotenberg there).

## D-195 — Browser engine delivery (2026-12-18)
Status: accepted (stage R4). Refines D-170.
Decision:
- The browser engine returns an HTML page (`resources/pdf/browser.blade.php`, Indonesian text, noindex, no inline
  JavaScript) carrying an escaped JSON payload: file name, page options, the rendered HTML and the fonts. The Vite
  entry `resources/js/pdf/browser.js` builds the PDF on the viewer's device with pdfmake and html-to-pdfmake
  (`render.js`, pure and unit-testable) and downloads it, with a "Unduh lagi" button.
- `pdf.browser.entry` (`PDF_BROWSER_ENTRY`) names the Vite entry; it stays empty, so the engine is unavailable and
  the chain falls back, until the frontend stage adds `resources/js/pdf/browser.js` to the Vite inputs.
- Open: serve the page with `Cache-Control: no-store` and `X-Robots-Tag: noindex` (route stage); the payload is
  about 1.9–3.6 MB with fonts (font URLs later); the bundle is about 870 kB (lazy loading later).

## D-196 — PDF archive (2026-12-18)
Status: accepted (stage R4). Refines D-170 and §2.7.
Decision:
- Tenant table `pdf_archive`: document type, optional subject (type and id), engine, SHA-256 of the bytes, path,
  size, `created_by` (string, e.g. `user:<id>`, convention settled in R6), `created_at`. Rows are immutable (an
  update throws).
- `PdfArchiver::archive()` renders with the Archive context (server engines only), stores the file on the school
  disk under `pdf-arsip/<type>/<YYYY>/<MM>/<random 40>.pdf` (no NIK/NISN or names in paths) inside a transaction and
  deletes the file if the insert fails; `verify()` recomputes the SHA-256 from storage.
- Open: a file can be left without a row when a caller's outer transaction rolls back (cleanup job later);
  retention of archived files is not a setting yet.

## D-197 — PDF test harness (2026-12-18)
Status: accepted (stage R4).
Decision:
- PDF tests check text with `pdftotext` (poppler-utils, CI and dev only) through `tests/Feature/Pdf/Support/PdfText`.
  An engine that is not reachable skips its tests locally; in CI `PDF_TESTS_REQUIRE_ENGINES=1` turns a skip into a
  failure.
- CI's test job runs a Gotenberg service (`GOTENBERG_VERSION` from `stack.env`), installs poppler-utils, and sets
  up Node and pnpm so the browser engine is tested end to end: headless Chrome runs `render.js` with pdfmake on the
  driver's payload, writes the PDF as base64 into the page, `--dump-dom` prints it and pdftotext checks the text.
  `compose.dev.yaml` has the same Gotenberg service.
- A fake driver (`FakePdfDriver::bind(failing: …)`) tests the fallback chain without engines.

## D-206 — Sign-in stack and the two guards (2026-12-18)
Status: accepted (stage R5). Refines D-021, D-024, D-167 and plan §2.1 step 6.
Decision:
- Laravel Fortify 1.45 for every sign-in flow, with its first-party passkeys (`laravel/passkeys`, WebAuthn); no
  other auth package. spatie/laravel-permission for school roles (D-208).
- Two guards: `web` (school staff, `users` on the `tenant` connection, school hosts only) and `platform` (Platform
  Admin, `platform_users` on the `central` connection, central hosts only). An `AuthContext` middleware chooses the
  guard from the host on every request (`Auth::shouldUse`, Fortify guard and password broker, passkey user and
  passkey models, relying party id = the current host, allowed origin = the current origin), so the audit resolver
  and every check use the right guard. Session cookies are host-only, so a session never crosses schools or the
  central host; a school route ignores a `platform` session and the reverse.
- One sign-in field accepts email or username (`username`: lower case letters, digits, dot, hyphen, underscore,
  3–32 characters, unique per school). A deactivated account gets a friendly refusal; sign-in and the two-step code
  are rate limited (D-023).
- Platform Admins: all equal for now (no platform roles); created by `spmb:platform:admin` (temporary password shown
  once) or by another Platform Admin; two-step verification is always required for them; passkeys allowed.

## D-207 — Temporary passwords, two-step verification and passkeys (2026-12-18)
Status: accepted (stage R5). Refines D-021, D-022, D-024.
Decision:
- A new account or an admin reset gets a random temporary password (shown once, never emailed) and
  `password_change_required`; until the user picks a new one every page sends them to "Ganti kata sandi". The user
  changes their own password in Profil (current password required).
- Two-step verification is Fortify's TOTP with confirmation and eight recovery codes shown once (regenerating shows
  new ones). Five wrong codes in one sign-in cancel it and send the user back to the sign-in page. Members of the
  roles in `security.two_factor_required_roles` (school) and every Platform Admin are sent to setup until it is on
  and cannot switch it off; an admin with `pengguna.edit` can switch off another user's two-step verification when
  phone and codes are lost (audited).
- Passkeys are optional, added and removed in Profil (name, last used). Signing in with a passkey requires user
  verification and counts as both steps; it still respects deactivation and a forced password change.

## D-208 — School roles from code, permissions per school (2026-12-18)
Status: accepted (stage R5). Refines D-130, D-145, D-167, D-185.
Decision:
- The roles of D-130 (Super Admin, Admin Sekolah, Panitia, Bendahara, Pimpinan, Petugas Perlengkapan, Petugas Tes)
  and their permissions are a catalogue in code (`App\Auth\Roles\SchoolRoles`), written into each school database
  (laravel-permission tables on the `tenant` connection) at school creation and by `spmb:roles:sync`; the
  permission cache is per school. Every permission key comes from `PermissionRegistry`; `wawancara.*` is never in a
  role (granted per user). No role editor yet; checks are always by permission, never by role name.
- A module's routes check its own permissions; a permission of a switched-off module grants nothing.
- Rules of D-021/D-145 are enforced in policies: only `pengguna.kelola-admin` manages Super Admin accounts and the
  role; nobody deactivates themselves or changes their own roles; the last active Super Admin cannot be demoted or
  deactivated; deactivation keeps the data and can be undone; no hard delete of staff. Staff accounts count against
  `plan.staff_accounts` (support users do not).

## D-209 — Support access (2026-12-18)
Status: accepted (stage R5). Implements D-167.
Decision:
- The school's Super Admin (`sistem.keamanan`) switches on support access with an end time (at most
  `platform.support.max_grant_days`) and a role whose permissions support gets (default Admin Sekolah; never
  `wawancara.*`), only when `plan.support_access` allows it. The grant lives in central `support_grants` and mirrors
  `support.access.enabled/until` in the school settings. Switching it off or reaching the end time ends the grant.
- The platform panel's "Akses dukungan" lists active grants; "Masuk" creates a one-time hand-over (random token,
  stored hashed, bound to the Platform Admin and the school, valid `platform.support.handover_seconds`) and redirects
  to a temporary signed URL on the school's primary domain. The school route consumes the token atomically and signs
  in a hidden support user of that school (one per Platform Admin, no password, not in user lists or staff counts)
  with the grant's role, marking the session with a `support_sessions` row.
- Every request of a support session re-checks the grant and the session; an ended grant or session signs it out.
  Pages show a "Mode bantuan" banner. Every change is audited with the Platform Admin as actor and the support
  session id (`AuditActor::platformUser(..., supportSessionId)`), in the school's audit log; start and end are also
  in the central audit log. The school sees active and past support sessions and can end them.
- Without an active grant a Platform Admin gets nothing from any school route (isolation suite).

## D-210 — Browser tests and request id (2026-12-18)
Status: accepted (stage R5). Refines plan §9 and D-184.
Decision:
- Browser tests use Playwright Test (`@playwright/test`, pinned to the version of the cloud image's Chromium, now
  1.63.0) instead of the Pest browser plugin named in plan §9: the virtual authenticator for passkeys needs a Chrome
  DevTools Protocol session (`WebAuthn.addVirtualAuthenticator`), which the Pest plugin does not expose.
- The app is served by PHP's built-in server against dedicated `spmb_browser_*` databases (never the dev or test
  databases), set up by the testing-only `spmb:testing:browser-setup` with the two demo schools on `*.localhost`
  hosts (a secure context, so WebAuthn works over http). Test data comes through the testing-only
  `spmb:testing:fixture` command and classes in `tests/Browser/Fixtures`. Specs live in `tests/Browser/specs`;
  `pnpm run test:browser`; CI job `browser` gates publishing.
- `AssignRequestId` is the first middleware: it keeps a valid incoming `X-Request-Id` or makes one, captures the
  audit request context once per request (Octane-safe) and returns the id on every response.

## D-211 — Reference database schema, read-only for the app, local origin schools per school (2026-12-18)
Status: accepted (stage R6). Refines D-057, D-058, D-164 and §6.1.
Decision:
- The `reference` database (one for the platform) holds `regions` (Kemendagri code as primary key, `parent_code`,
  `level` 1–4, name, normalised `search_name`, dataset version), `schools_reference` (SD, MI, SDLB, Paket A, other;
  NPSN unique when known; region codes and names; `source`, `version`, `is_active`) and `reference_versions` (one row
  per dataset with the imported version and time).
- The app reads it through `ReferenceModel` subclasses (`Region`, `ReferenceSchool`, `ReferenceVersion`) on the
  `reference` connection, whose builder and model write methods throw `ReferenceIsReadOnly`. In the database the app
  role (`database.app_role`) only has SELECT on the reference tables (the migration revokes the rest when the role
  exists and is not the owner). Imports write through the `reference_owner` connection
  (`REFERENCE_OWNER_DB_*`, defaulting to the reference credentials), only from the console. A school can never
  write reference data.
- Each school keeps its own additions in the tenant table `origin_schools_local` (same shape, no source/version),
  audited, deactivated rather than deleted. An NPSN already on the national list or on the school's list is refused.
- The bundled lists live in `database/reference` (`wilayah`, cahyadsn/wilayah, MIT; `sekolah-sd-mi`, 38 province
  files) with manifests holding counts and checksums; `referensi:import` verifies them before writing and follows
  the D-058 rules (upsert by NPSN, else name + district + regency; never delete; never touch `is_active`; never wipe
  a value with an empty cell; `NP…` numbers are not NPSNs).
- Import details: a mismatch with the manifest (count or checksum) refuses before anything is written; regions load
  before schools, one transaction per list (a later failure keeps the lists already loaded); a version already in
  `reference_versions` is skipped unless `--force` (`--only=<list>` loads one list); rows with the same NPSN in one
  run are merged; an NPSN found later fills a school stored without one (matched by name and region); school region
  names are kept as the source writes them (spaces collapsed) and a region code stays null when the name cannot be
  matched. `source = 'bundled'`.
- Region matcher (`RegionMatcher`), wider than the old one: "Kota Adm."/"Kab. Adm." and "Kep." → "Kepulauan",
  district names starting with "Kota" are retried without it, and a one- or two-letter typo is accepted only among at
  most 3 candidates under the known parent; a tie leaves the level empty. On the 2026-11-18 list every school gets a
  province and regency, 1,108 have no district and 4,083 no village.
- Each run that loads something writes one central audit event `imported` (new `AuditEvent::Imported`, CHECK
  rebuilt on both audit tables), `auditable_type = 'reference_import'`, the list names as id, previous versions as
  old values and versions plus counts as new values, actor console `referensi:import`.
- Measured: the full import (91,599 regions; 177,421 schools, one duplicate NPSN merged; 3 `NP…` numbers stored
  without NPSN) takes about 14 s and 330 MB; the test of it is in the `slow` group (`composer test:slow`, own CI
  step), left out of `composer test`.

## D-212 — Reference search with pg_trgm and public lookup endpoints (2026-12-18)
Status: accepted (stage R6). Refines §6.3.
Decision:
- Search text is normalised in PHP (`SearchName::of`: ASCII, lower case, only letters and digits separated by single
  spaces) into `search_name` columns with trigram GIN indexes (`pg_trgm`, enabled in the reference database and in
  every school database). A query matches when `search_name` contains it or by word similarity (`q <% search_name`,
  threshold 0.45 set with `set_config(…, true)` inside a read-only transaction, so it never outlives the query under
  Octane); an 8-digit query also matches the NPSN exactly. Region search drops words such as desa, kel, kec, kab and
  prov from the query.
- Public JSON endpoints on school hosts, no account, throttled per IP (limits are class constants, no setting):
  `GET /sekolah-asal/cari` (30/min; ranking: exact name or NPSN, the school's active local list, the school's
  regency, its province from `school.identity.region_code`, then closeness; at most 20; `no-store`),
  `GET /wilayah/daftar` (120/min; children of a region, `public, max-age=86400` with an ETag) and `GET /wilayah/cari`
  (60/min; each result with its parents; `max-age=3600`). Each route has its own throttle counter. A query under three
  characters answers an empty list; an unknown parent 404. Reads only; reads are not audited. Callers send
  `Accept: application/json` and show their own text for 404 and 429 (Laravel's JSON bodies are in English).
- Staff manage the school's list on `/admin/referensi/sekolah` with the module permission `referensi.kelola`
  (route middleware `can:referensi.kelola`; R5's roles grant it). The Referensi module is switchable and on by
  default.
- Platform Admin page `GET /referensi` (`platform.referensi.index`) on the central hosts only, read-only: dataset
  versions, counts per region level and school level (inactive schools counted), region and reference school search
  (`ReferenceSchoolSearch`, reference rows only, inactive included), import steps. Counts are cached 600 s in the
  central cache under a key derived from `reference_versions`, so an import gives a new key. Module routes for central
  hosts are registered in a `booting` callback, once per central host, before the school routes; only the first
  host's route is named so `route:cache` accepts it. Access: Platform Admins only (`auth:platform`, D-206); a guest
  is sent to the sign-in page. (R6 shipped a stand-in `EnsurePlatformAdmin` answering 404; R5 removed it.)

## D-213 — Guest audit actor (2026-12-18)
Status: accepted (stage R6). Closes an open point of D-184 (audit log).
Decision:
- `AuditActorType::Guest` (`guest`) is the actor of a web request without a signed-in user (applicants have no
  account, D-008); `AuditActor::guest()` builds it and `ActorResolver` returns it for HTTP requests without a user.
  `system('guest')` is no longer used. Console and queued work stay `console` and `system`.
- The `actor_type` CHECKs of the school `audit_logs` and the central `central_audit_logs` are rebuilt from the enum
  by migrations dated 2027_01_06 (the central one is outside R6's tenant/reference range on purpose: the same
  change, one stage).

## D-214 — `created_by` convention for archived PDFs (2026-12-18)
Status: accepted (stage R6). Closes the open point of D-196.
Decision:
- `pdf_archive.created_by` holds `AuditActor::key()`: the actor type, plus `:<id>` (or `:<name>` when there is no id)
  — e.g. `user:12`, `platform_user:3`, `guest`, `system:scheduler`, `console:referensi:import`. It is a label for
  people and support, not a foreign key; the audit log stays the source of who did what.
- `PdfArchiver::archive()` fills it from the current audit actor when the caller passes none, cut to 64 characters;
  an explicit value longer than the column still fails.

## D-215 — Server health endpoint `/kesehatan` (2026-12-18)
Status: accepted (stage S2). Refines plan §10.1 (health column) and §10.2 step 3.
Decision:
- `GET /kesehatan` on central hosts only, without the `web` middleware group (no session, cookie or CSRF), unnamed.
  It returns JSON `{"status":"ok"|"fail","checks":{…}}` with HTTP 200 or 503. The checks are `central`,
  `reference`, `valkey`, `valkey_cache`, `storage`, `ssr` and `gotenberg`, each `ok`, `fail` or `skip` (skip when the
  service is not configured, e.g. SSR off in tests). It reports no versions, hosts or error texts.
- It is for the server only: it answers 404 when a `CF-Ray` or `CF-Connecting-IP` header is present, so through the
  tunnel it does not exist. `spmb check` and `check-app` call it on `127.0.0.1:<port>`; uptime monitors use the
  public `/up`.
- It is the one agreed exception to "S2 does not edit app/" (`app/Http/Controllers/Health/KesehatanController.php`,
  one line in `routes/web.php`, an entry in the isolation route coverage, tests in `tests/Feature/Health`).
- `config/database.php`: the `cache` Redis connection reads `REDIS_CACHE_*` (falls back to `REDIS_*`), for the
  separate evicting cache Valkey of D-199.

## D-216 — Server layout, the `spmb` CLI, backups and the monitoring split (2026-12-18)
Status: accepted (stage S2). Implements D-166, D-172 and D-199 (§10.2); changes the timing in D-198.
Decision:
- Layout: `/opt/apps/spmb/src` (read-only clone with a deploy key), `/opt/apps/spmb/spmb` and `check-app` are links
  into it. Per environment, `/opt/apps/spmb/<env>/` holds `app.env` (600), `releases/<tag>/` (a `git archive` of
  `deploy/` and `stack.env`; the last 3 are kept), `current`, `previous-tag`, `backups/` and `postgres-initdb/`.
  Compose project `spmb-<env>`. Port: the highest free one in 8100–8199, a line in `/opt/apps/PORTS`.
- `spmb` (bash, run with sudo by the owner) has `init`, `deploy`, `rollback`, `demo`, `reference`, `backup`, `restore`,
  `check`, `status`, `logs`, `artisan`, `compose`. `init` writes `app.env` with fresh secrets (`openssl rand`; `APP_KEY`
  `base64:`); run again, it keeps every value and appends keys new in the template. `deploy` refuses while any `=CHANGE_ME` is left or while another `spmb` runs (flock). It pulls the
  web and SSR images of the tag, makes a pre-deploy backup in production (not on the first deploy), runs the `migrate` one-off (central, reference, every
  school), then `up --wait`. A failed migration leaves the running release unchanged. `rollback` starts the previous
  tag without migrations (migrations stay two-step, §10.2). It removes only SPMB's own old image tags, never a
  global prune. `demo` is staging only and idempotent. `reference` runs `referensi:import` (D-211) in a one-off
  `migrate` container with PHP at 512M, because the import peaks near 360M, above the image's 256M limit for web
  workers. `restore` needs `--yes`.
- Backups now: one run = `pg_dump` of every SPMB database, a tar of the `storage` volume and a copy of `app.env`,
  with a manifest, in `<env>/backups/<stamp>-<kind>/`. Production runs it daily from cron. An optional restic copy to SPMB's own bucket runs when
  `<env>/restic.env` exists. pgBackRest WAL to R2 (D-165, D-199) comes in stage S4.
- `check-app` (read-only, `[ok]/[--]/[!!]` lines and `NEXT:` steps, exit 0 when fine, under 120 s) is what the
  server's `check.sh` calls; it runs `spmb check` for each environment that exists.
- Monitoring (D-198), split: the server side is part of S2 (`deploy/compose.ops.yaml` joins only `spmb-ops-ingest`
  when `SPMB_OPS_INGEST=1`; Uptime Kuma on `/up`, group `spmb`; Netdata; GlitchTip organization `spmb`). The app
  side (the `sentry/sentry-laravel` SDK with the scrubbing of D-198, and the `POST /errors` route) is app code. It
  moves to the next app stage that may edit `app/` (proposed: R7), together with installing Horizon. Meanwhile the
  `horizon` container falls back to `queue:work`, and `SENTRY_*` in `app.env` stay empty.

## D-217 — Production compose stack and the SSR image (2026-12-18)
Status: accepted (stage S2). Implements plan §10.1 and D-199; closes R3's open point on the production SSR container.
Decision:
- `deploy/compose.yaml` has web, horizon, scheduler, migrate (profile `tools`), ssr, gotenberg, postgres, valkey and
  valkey-cache. Every container is `read_only` with tmpfs, `cap_drop: ALL`, `no-new-privileges`, a memory limit, a
  healthcheck and json-file logs 10 MB × 5. Only web publishes a port (`127.0.0.1:${SPMB_PORT}:8000`). Web, postgres
  and both Valkeys have no CPU limit; horizon and scheduler keep one with `cpu_shares: 512`. Sizes come from
  optional `app.env` variables, so staging can run smaller. Networks: an internal `backend` and `default`. Volumes:
  `postgres-data`, `valkey-data`, `storage`.
- SSR runs from its own image `ghcr.io/arumiforge/spmb:ssr-<sha12>` (Dockerfile target `ssr`: Node slim, the
  self-contained `bootstrap/ssr/ssr.js`, user `node`, port 13714). This keeps Node out of the app image. `app` stays
  the last Dockerfile stage and the Debian base is kept (D-199).
- PostgreSQL: the `postgres` superuser is refused over TCP (`pg_hba`). The init script creates the role `spmb_app`
  (LOGIN, CREATEDB), which owns `spmb_central` and `spmb_reference` and creates the school databases. The scripts are
  mounted from the fixed `<env>/postgres-initdb` (copied by `deploy`), not from a release directory, so a deploy does
  not recreate the database container. `DB_SSLMODE=disable` on the internal network.
- Valkey split as D-199 says: `valkey` (AOF, `noeviction`) for queues and sessions, `valkey-cache` (`allkeys-lru`,
  no persistence) for the cache.
- Third-party images take their versions from `stack.env` (`POSTGRES_VERSION`, `VALKEY_VERSION`,
  `GOTENBERG_VERSION`); the app and SSR images take the tag `spmb deploy` sets. No digests in compose for now.
- Open (later decisions): `spmb_app` owns the tables, so the append-only `REVOKE`s do not bind it. An owner role
  for migrations next to a runtime role is needed before a school goes live. The reference database gets a
  read-only role at the same time. The app containers can read `DB_ROOT_PASSWORD` from `app.env` (low risk while the
  superuser is refused over TCP). Changing `DB_PASSWORD` later also needs an `ALTER ROLE spmb_app`.

## D-218 — The CI stack test is the proof that the stack runs (2026-12-18)
Status: accepted (stage S2).
Decision:
- The CI `image` job builds and scans (Trivy) both the app and SSR images. It then runs `tests/deploy/stack.sh`: with
  the real `spmb` CLI and `deploy/compose.yaml` it does `init`, `deploy`, `demo` twice (with two demo schools on
  example hosts), `reference` (the full import) and `spmb check`. It requires that each school page is server-rendered and that `/kesehatan`
  answers 404 with a Cloudflare header. On failure it prints `spmb status` and the logs; the stack is always taken
  down. This is S2's "runs locally with the CI image" check, on every PR.
- The `deploy-scripts` job runs shellcheck on every server script and `tests/deploy/run.sh` (the CLI with fake
  `docker`/`curl`). `publish` needs both jobs and pushes `:<sha12>` and `:ssr-<sha12>` to GHCR.
- CI holds no server credentials (D-199). The owner deploys by hand with `spmb deploy <env> <sha12>`.

## D-219 — School provisioning as ordered, retryable steps (2026-12-18)
Status: accepted (stage R7).
Decision:
- A new school is provisioned by `ProvisionSchool` (queue `provisioning`, one try, not tenant aware) through the
  `Provisioner`, which walks `ProvisioningSteps::STEPS` in order: `database`, `migrate`, `roles`, `plan`, `preset`,
  `domains`, `dns`, `super_admin`. Each step implements `ProvisioningStep` (key, Indonesian label, `run()` returning
  an English log line), must be idempotent and throws `ProvisioningFailed` with a plain reason. Adding a step is one
  line in `STEPS`.
- Each attempt is a `provisioning_runs` row with one `provisioning_steps` row per step (status, message, error,
  times). The school page shows the run as a live log and the provisioning checklist of D-203. "Ulangi" re-runs the
  run from the start; steps already done are no-ops.
- `schools.status` gains `provisioning`; the school becomes `active` only when every step is done. Suspend, activate
  and archive change the status only (billing and what a suspended school still serves come in R9).
- The Super Admin account is created through the Pengguna module with a random temporary password, stored encrypted
  on the run, shown once to the Platform Admin who started it and then wiped. The invitation mail carries no password.
- `spmb:school:create` uses the same `Provisioner` synchronously (`--plan`, `--admin-email`, `--admin-name`).
- Open: a run stuck in `running` (worker killed) cannot be retried yet (no timeout); Horizon's job timeout is below
  `retry_after`, so steps longer than about 80 s need their own queue connection.

## D-220 — Domains: Cloudflare automation behind an interface and a status checklist (2026-12-18)
Status: accepted (stage R7).
Decision:
- `CloudflareClient` (HTTP implementation and `FakeCloudflareClient`) is configured from `platform.cloudflare.*`
  (token, account id, tunnel id; token from env only and never logged). The token needs Zone DNS Edit and Cloudflare
  Tunnel Edit. `CLOUDFLARE_FAKE=true` (local and testing only) binds the fake client and a fake DNS resolver.
- `DomainConnector::connect()` adds a tunnel ingress rule for the host (before the catch-all) and a proxied CNAME to
  `<tunnel>.cfargotunnel.com`; both are idempotent and an existing A/AAAA record is never overwritten. The tunnel
  service comes from `CLOUDFLARE_TUNNEL_ORIGIN` or is copied from the central host's rule. Without Cloudflare
  settings it changes nothing and says the DNS must be set by hand. Used by the "Hubungkan" button and the
  provisioning step `dns`.
- `DomainChecker` checks: resolves, zone, DNS record, ingress, HTTPS (`/up` answers 2xx) and school (the host serves
  this school). Zone, DNS and ingress are skipped when Cloudflare is not configured. A domain is `ok` when it
  resolves, HTTPS and school pass and nothing failed. The school proof is an HMAC of the school id with the app key,
  served at `/.well-known/spmb-sekolah` on school hosts (404 on central hosts).
- `domains.status` (`pending`, `ok`, `failed`) and `checked_at`; every check is stored in `domain_checks` (newest 30
  kept). `CheckDomain` runs on the `maintenance` queue; `spmb:domains:check` checks every domain daily at 03:17.

## D-221 — Kondisi server page and Horizon for Platform Admins (2026-12-18)
Status: accepted (stage R7).
Decision:
- "Kondisi server" (`/kondisi-server`) shows the facts of `/kesehatan` (D-215) through the same shared checks, plus
  whether backups are configured (`BACKUP_PGBACKREST_STANZA`, `BACKUP_R2_BUCKET`: set or not, never values). It runs
  no shell command (D-203).
- Horizon is installed with package discovery off; `bootstrap/providers.php` registers `App\Providers\Horizon
  ServiceProvider` and then Horizon's own provider, so its commands exist in production and its routes are only
  where we put them. The dashboard is served on the first central host only (bound to `horizon.invalid` when there
  is none), behind `web`, `central`, `auth:platform` and `Horizon::auth` (Platform Admin, no current school).
- Two supervisors: `spmb-users` (high, default, messages, pdf; auto-balanced up to `HORIZON_MAX_PROCESSES`) and
  `spmb-background` (provisioning, maintenance, low; one ordered worker). Recent and completed jobs are kept 1 hour,
  failed jobs 7 days; Redis prefix `spmb:<env>:horizon:`.

## D-222 — Sentry with scrubbing and browser error reports (2026-12-18)
Status: accepted (stage R7).
Decision:
- `sentry/sentry-laravel` sends to GlitchTip (D-216) with no PII, no request bodies and no SQL bindings; trace rate
  from env (default off); environment and release from `SENTRY_ENVIRONMENT` and `SENTRY_RELEASE`.
- `App\Monitoring\Scrubber` cleans every event and breadcrumb (D-198): NIK/NISN/KK and long numbers, phone numbers,
  emails, IPs, tokens, query strings, SQL and values PostgreSQL repeats in errors, headers, cookies, form data and
  personal keys. Only the user id is kept. Scrubbers are `Class::method` strings in `config/sentry.php` so
  `config:cache` works. Free-text names inside exception messages cannot be detected.
- `POST /errors` (central and school hosts, CSRF kept, 10 per minute per host and IP, 16 KB limit) takes reports from
  `resources/js/lib/error-reporter.ts` (uncaught errors, unhandled rejections, React root errors; each once, at most
  5 per minute, never during SSR). Only the path is kept; the school tag comes from the host. With an empty
  `SENTRY_BROWSER_DSN` the endpoint answers 204 and drops the report.

## D-223 — Central front page, Platform Admin home and platform settings page (2026-12-18)
Status: accepted (stage R7).
Decision:
- On a central host `/` serves a signed-in Platform Admin (guard `platform`) the Platform Admin home and everyone
  else, school staff included, the portal front page; `/en` and `/ar` always show the front page. The central `/` is
  no longer behind sign-in. The routes stay unnamed; language links fall back to the `beranda` names
  (`PublicRoute::urlIn`). Controllers in `App\Central\Home`.
- The front page is server-rendered in Indonesian, English and Arabic (right to left), names no school and reuses
  the public shell through the `chrome` prop of `PublicLayout`. Contact details come from
  `platform.identity.{name,email,phone}`; until they are filled in it says contact is not available yet.
- The Platform Admin home reads central tables only (`schools`, `provisioning_runs`, `domains`): school counts per
  status linking to the filtered list, the latest 5 runs, up to 10 failed domains with a total, and shortcuts that
  appear only when their routes exist. It is client-rendered like other admin pages.
- `/pengaturan-platform` is built from the settings catalogue: `platform.*` keys grouped by their second segment, one
  form and one `PUT pengaturan-platform/{group}` per group, so new keys appear without page changes. Secrets are
  write-only (the browser learns only whether one is set; empty keeps, typed replaces, "clear" removes). Env-only
  keys show their status only; keys whose env variable is set are read-only with the variable's name; the server
  refuses changes to both. Only changed values are saved, a group in one central transaction, audited per key by
  the existing setting-changed entry (secrets masked).
- Open: `platform.identity.logo` is a text path until an upload field exists; bank accounts and AI connections are
  edited as JSON (AI connections are a secret, so write-only).
## D-224 — The Pengaturan module: settings pages, tables and permissions (2026-12-18)
Status: accepted (stage R8). Applies plan §5, §13 row R8, D-169, D-203.
Decision:
- `app/Modules/Pengaturan` is a core module (cannot be switched off). Its staff pages live under `/pengaturan/…` on
  school hosts, behind `auth:web` and one permission each: `pengaturan.sekolah` (identity, branding, languages, time
  zone, mail sender), `pengaturan.pendaftaran` (academic years, classes and statements, waves, number strategy,
  document types, form, flows), `sistem.pengaturan` (technical settings and PDF engines) and `sistem.modul` (module
  switches, only within `plan.modules`).
- Values that are one per school stay in the settings store (R2, audited, env > stored > default). Lists are tenant
  tables owned by the module: `academic_years`, `class_types`, `class_statements`, `registration_waves`,
  `document_types`, `form_definitions` and `flows` (shapes in `docs/data-dictionary.md`). Every model is audited
  (`AuditsChanges`) on the `tenant` connection; deletes are refused while a row is in use (`RESTRICT`) and a row can
  be switched off instead.
- Uploaded branding images and document templates go to the `school` disk (`branding/…`, `templates/…`); the
  settings keep the stored path and a school route serves the file, so no URL with another school's path can work.
- Translations: a shared `lang/<locale>/Pengaturan.php` and one file per area (`PengaturanSekolah`,
  `PengaturanPendaftaran`, `PengaturanSistem`, `PengaturanChecklist`), so parallel work does not collide.
- A document type's code is derived from its name when it is created and never changes (applicant rows will point at
  it). Uploading the first example file switches it on; removing it switches it off. A replaced file is deleted unless
  another type still uses it.

## D-225 — Preset sections for lists, and client presets built from `clients/` (2026-12-18)
Status: accepted (stage R8). Extends the preset format v1 of R2 (`Preset::PENDING_SECTIONS`); applies D-169, D-205.
Decision:
- A preset may carry `academic_years`, `classes` (with their statements), `statements` (for every class), `waves`,
  `document_types`, `form` and `flows` next to `settings` and `modules`. Each section has an applier that the owning
  module registers with `PresetApplier`; applying is idempotent (matched by code), `--overwrite` replaces values,
  and dry runs list what would change. `lists` and `templates` stay pending until the module that owns them.
- `assets` lists files of the preset folder (logos, icon, share image, document templates) that are copied to the
  school disk and named in settings, so a preset carries a school's look as data.
- A client preset lives in `database/presets/<name>/` and names its source folder in `source` (`clients/<dir>`).
  `spmb:preset:from-client <dir> <name>` builds it from `clients/<dir>/setup.json` and `branding/branding.json`; code
  and tests never name the client. The reproduction test finds presets with a `source`, applies each to a fresh
  school and exports the tables back to the `setup.json` shape, which must equal the source (notes ignored).
- `umum` holds neutral defaults any school can start from (one class "Reguler", the usual documents, the standard
  form and flow, no waves). `demo` holds invented demo data (D-205): identity, three languages, an academic year,
  classes with statements, three waves, documents. The applicant "Contoh Lengkap" joins `demo` with the Pendaftaran
  stage, which owns applicants.
- Section appliers implement `PresetSection` and are registered in the module provider's `boot()` through
  `PresetSections`; a section that copies files implements `UsesPresetFiles`. Waves name their academic year by code,
  so `academic_years` applies before `waves`. A document type's example file is written `template: "assets/<file>"`
  in the preset and copied to `templates/<file>`; its content must match its extension. Registration number patterns
  are checked by the preset tests, not by `PresetApplier::check()`.

## D-226 — Registration number pattern (2026-12-18)
Status: accepted (stage R8). Fills `registration.number.strategy` = `pattern` (plan §5).
Decision:
- Tokens: `{YEAR}` (four-digit start year of the academic year), `{YY}` (its last two digits), `{G}` (wave number
  1–9), `{K}` (class code 0–9) and one counter run of `0` or `N` in braces (`{0000}`, `{NNN}`, 2–6 digits). Other text
  is copied as it is. Exactly one counter is required; unknown tokens are refused with a plain message.
- The counter counts per `registration.number.scope`: `academic_year` (one counter per year) or `all`. `setup.json`'s
  older `year` maps to `academic_year`. The page shows a live preview with example values.
- Other strategies are added as classes behind the same interface when a school needs them (never `if school`).

## D-227 — Setup checklist on the school dashboard (2026-12-18)
Status: accepted (stage R8). Applies D-203.
Decision:
- A checklist registry collects items from modules: key, label, the page that completes it, the permission needed to
  see it and a check that reads the school's data (identity filled, logo set, a current academic year, at least one
  open or upcoming wave, active document types, a published form, a second staff account). Pengaturan registers the
  R8 items; later modules add their own.
- The dashboard shows the checklist to users with `pengaturan.sekolah` or `pengaturan.pendaftaran` while an item is
  open, with the count done; it hides when all are done. Items are computed per request (cheap counts), not stored.
- API: an item implements `App\Modules\Pengaturan\Checklist\ChecklistItem` (`key`, `label`, `hint`, `permission`,
  `route`, `available`, `done`) and is registered on the `SetupChecklist` singleton in a provider's `boot()`; a user
  sees an item only with its permission and while `available()` is true. A route that does not exist yet shows
  "Halamannya segera tersedia" instead of a link.
- Identity counts as done with name, address and one contact (phone, WhatsApp or email); the logo with either logo;
  the team with two or more active staff (support and deactivated accounts do not count). The "ready" message can be
  hidden per user in the browser's storage (per host, so per school); no table or route is needed for it.

## D-228 — Form builder and flows as data (2026-12-18)
Status: accepted (stage R8). Applies D-165 (forms and flows as data).
Decision:
- `form_definitions` keeps versions of the applicant form: steps, sections and fields as jsonb, each field with a
  mode (`required`, `optional`, `staff` — only staff fill it — or `hidden`) and translated labels. The built-in field
  catalogue lives in code; a school can reorder, relabel, set modes and add its own simple fields (text, number,
  choice, date, yes/no). Saving a change creates a new draft version; publishing makes it the one used for new
  applicants, and earlier applicants keep the version they used.
- The standard form has the five steps of the previous system (student, parents, school of origin, choices, check)
  and ships in `umum`; the owner confirmed on 2026-12-18 that the form starts with the student's data (the
  previous system asked for the class first). Flows (`flows`) hold the ordered stages an applicant passes (registration, documents, test,
  interview, announcement, re-registration) with switches per stage; modules read them instead of fixed code.
- Shapes: a definition is `{steps: [{key, label: {id, en?, ar?}, sections: [{key, label, kind, fields?}]}]}` with
  `kind` one of `fields`, `documents`, `statements`, `summary`; `FormDefinitionValidator` checks it on every save and
  on preset apply. A flow (`flows.key = applicant`) is `{stages: [{key, enabled, options}]}`: `documents.check_by_staff`,
  `test.has_scores`, `interview.with_parents` (interview off by default), `announcement.show_scores`,
  `reregistration.with_payment`. Discarding a draft frees its version number for the next draft. Equipment joins the
  flow with R22.

## D-229 — Decorative SVGs go through Vite (2026-12-18)
Status: accepted. Replaces the SVG part of D-086 (`scripts/minify-assets.mjs`, svgo copies in `public/assets/img/`).
Context: the CSS in `resources/css/visual/` pointed at `/assets/img/{pola,pemisah,memuat,langkah,tombol}/*.svg`, the
copies D-086's script wrote at build time. The rewrite dropped that script, so the image had no such files.
Decision:
- The visual CSS refers to the originals with relative paths (`url("../../img/pola/pola-kawung.svg")`) and is
  imported in `resources/css/app.css`. Vite fingerprints each SVG into `public/build/assets/`, so the image gets them
  from the existing `public/build` copy with long-lived caching. No extra build step, dependency or git-ignore entry.
- `build.assetsInlineLimit` in `vite.config.ts` keeps files from `resources/img/` as files, not data URIs: the CSS
  every page loads stays small, each SVG is cached on its own, and `memuat-kecil.svg#diam` needs a real file.
- No svgo: Vite copies the SVGs as written. They are small (about 10 KB together) and compressed in transit; Codex
  delivers them tidy (`spmb-ai-image`). New SVG visuals go into `resources/img/<area>/` and are referenced from CSS
  or imported from TypeScript, never placed in `public/assets/img/`. WebP paintings stay in `public/assets/img/`.

## D-230 — Billing schema and where the subscription lives (2026-12-19)
Status: accepted (R9).
Context: R2 left plans and `PlanLimits` reading `schools.plan_id`; R7 added manual school status actions. R9 adds
subscriptions, invoices, payments and reminders, and the school's Super Admin needs a page for them.
Decision:
- Code in `app/Central/Billing` (models, enums, `SubscriptionChanges`, settings reader, Platform pages, jobs);
  `Plan` stays in `App\Platform\Plans` and gains `description`, `sort_order` and `retired_at`. All billing tables are
  central: `subscriptions` (one per school), `subscription_events` (append-only history: status, end date, plan and
  hold changes with reason and actor), `subscription_invoices`, `subscription_payments`,
  `subscription_payment_proofs`, `subscription_reminders` and `billing_counters`.
- `SubscriptionChanges` is the only writer of a subscription. It records an event for every change, audits through
  `AuditsChanges`, and mirrors the subscription onto `schools.plan_id` and `schools.status` (trial, active, grace and
  read_only → active; suspended → suspended; archived → archived). A school still in provisioning is left alone.
- `PlanLimits` keeps its public API and reads the plan from the subscription, falling back to `schools.plan_id`.
- The period `academic_year` runs twelve months from the end date, like `yearly`; the school's academic year dates
  are not used for billing.
- The school side is the core module `langganan` (provider `App\Central\Billing\School\LanggananModule`, registered
  by `BillingServiceProvider`), permission `sistem.langganan` (Super Admin only), React pages under
  `resources/js/pages/Langganan`. `app/Modules/Pembayaran` stays free for the school-fee module (R21).
- Central models audited from a Platform Admin host have no current school; `ModelAuditor` then takes the model's own
  `school_id`, so every billing audit row names its school.
- Plans are never deleted. Retiring sets `active = false` and `retired_at`; restoring clears both. `Plan::choosable()`
  leaves retired plans out of the school wizard, the new-school form and plan changes. The plan form saves every
  `plan.*` limit key: a blank count means no limit (`null`), and "all" on a list means `null`.

## D-231 — Subscription lifecycle and the open-wave hold (2026-12-19)
Status: accepted (R9). Builds on D-168 and D-230.
Context: a lapsed subscription must lose access step by step, but never while the school is taking registrations.
Decision:
- `spmb:subscriptions:tick` runs daily at 00:15 on the central scheduler (`onOneServer`, `withoutOverlapping`) and
  queues one `TickSubscription` job per school on the `maintenance` queue, unique per school per UTC day. The job
  makes the school current only to read its time zone (`school.timezone`) and its registration waves, and leaves no
  school current behind.
- Steps are counted in the school's calendar days from `status_since`: trial or active past `ends_on` → grace
  (from `ends_on` + 1); grace for `platform.subscription.grace_days` → read_only; read_only for `read_only_days` →
  suspended; suspended for `archive_after_days` → archived. Each step starts on the day the previous one ran out, so
  a late tick catches up and records every step with its own day (`details.effective_on`). A second run on the same
  day changes nothing. `subscriptions.ticked_at` records the last tick and is not audited.
- Hold (D-168): while `platform.subscription.hold_during_open_wave` is on and a switched-on (`is_active`) wave is
  open in the school's time zone, trial and active still move to grace, but nothing leaves grace; the hold is
  recorded once in the history. It ends when the wave closes or the setting is turned off; a grace that already ran
  out then moves to read_only that day, and the read-only days count from there.
- Platform Admin actions (extend, suspend, activate, archive, change plan) go through `SubscriptionChanges` with a
  required reason; R7's school status actions become subscription actions when the school has a subscription.
- Every manual action needs a reason (at most 500 characters) and uses `BillingClock::today()`. Start needs a plan
  and the status trial or active, and is refused for a school still provisioning or one that already has a
  subscription. Extend needs a date after the current end date and makes a lapsed subscription active again; a
  trial stays a trial, so the trial can be lengthened by hand. A confirmed payment (`extendByPeriod`) also ends a
  trial: the subscription becomes active from the day of the confirmation, with the payment's reason. Change plan
  refuses the same plan or a retired one. Suspend, activate and archive follow `SubscriptionChanges::allowsManual`
  (archive only from suspended). The status buttons on the school page call `SubscriptionChanges::transition` with
  the reason when the school has a subscription and is not provisioning, and the old `SchoolChanges` otherwise.

## D-232 — What each subscription state allows on a school host (2026-12-19)
Status: accepted (R9). Builds on D-231.
Decision:
- One middleware, `App\Central\Billing\Access\SubscriptionGate`, is appended to the `web` group and acts only on
  school hosts. `SchoolAccess` answers the same questions for code: `state()`, `mayAcceptRegistrations()` (no
  subscription, trial, active or grace), `isReadOnly()`, `isStopped()`, `showsBanner()`, `subscription()`,
  `forget()`. The status is read once per routed request and kept in a request attribute (Octane-safe); console and
  queue code read it on every call. A school without a subscription counts as paid up, unless `schools.status` was
  set to suspended or archived by hand, which then gives the state.
- trial, active: no change. grace: everything works; signed-in staff get the shared prop `subscriptionBanner` (state, end
  date, message, link to `langganan` only for users with `sistem.langganan`).
- read_only: GET and HEAD pass; other requests are refused (staff: back with an error message; JSON: 403; public: a
  403 page), except the route-name patterns in `SubscriptionGate::READ_ONLY_ALLOWED` (sign-in and sign-out,
  two-step, passkeys, forced set-up, password confirmation and reset, profile security, `dukungan.*`, `langganan*`,
  `cek-status*`, `errors.store`). Applicant status-check routes must be named `cek-status*` (R12).
- suspended: the friendly `errors.school-stopped` page with HTTP 503 and no school data (Inertia visits get a
  full-page redirect), except `SubscriptionGate::SUSPENDED_ALLOWED` (sign-in, forced set-up, `dukungan.*`,
  `langganan*`, `errors.store`), so the Super Admin can still pay; a valid support session is treated as read_only.
  Central (Platform Admin) hosts are never gated.
- archived: the same `errors.school-not-found` 404 as an unknown host.
- The public registration form (R11) asks R11's `RegistrationGate` (D-240); `BillingServiceProvider` binds it to
  `SubscriptionRegistrationGate`, which allows exactly when `SchoolAccess::mayAcceptRegistrations()` and leaves the
  closed-page text to the form's own translated "gate" message.

## D-233 — Subscription payments, proofs, numbers and billing PDFs (2026-12-19)
Status: accepted (R9). Builds on D-230 and D-231.
Context: schools pay by bank transfer and send a proof; a Platform Admin checks it. Invoices and receipts need
numbers and PDFs a school can keep.
Decision:
- The school's Super Admin pays from `/langganan` on the school host (route `langganan`, permission
  `sistem.langganan`): plan, end date, open invoice, payment history and a proof upload (JPG, PNG, WebP or PDF, at
  most `platform.subscription.proof_max_kb`). One payment per subscription can wait for review at a time (checked in
  code under a row lock on the subscription). The open invoice is created on demand or when a payment comes in, due
  after `platform.subscription.invoice_due_days`.
- A proof is stored on the school's private `school` disk at `billing/proofs/<uuid>.<ext>` with its SHA-256, real MIME
  type and size. The Platform Admin gets it only from the owning school, after a SHA-256 check, with `nosniff` and
  `no-store`; `?unduh=1` downloads it.
- A Platform Admin reviews payments at `/pembayaran` and records manual payments. Confirming runs in one central
  transaction: the payment is confirmed with `extended_from` and `extended_to`, the invoice is paid, the subscription
  is extended by one plan period (`SubscriptionChanges::extendByPeriod`) and a receipt is issued; `PaymentConfirmed`
  fires after commit. Rejecting needs a reason, which the school sees; the reason for confirming is optional and goes
  into the subscription history. A payment is decided once. `decided_by` holds the audit actor key and
  `decided_by_name` the name, with no foreign key to platform accounts.
- Invoice and receipt numbers are `INV-YYYY-NNNNNN` and `KWT-YYYY-NNNNNN` from the central `billing_counters` table
  (one key per year, `upsert … returning`).
- The PDFs are rendered with the school's engine for the document type, limited by `plan.pdf_engines` (never the
  browser engine for archive copies), and archived once at issue in the school's own PDF archive (`PdfArchiver`
  through `$school->execute`). They are served from the archive after a SHA-256 check. A copy is archived again when
  the row or file is missing, the checksum fails, or the copy is older than `paid_at` (or `updated_at` for a cancelled
  invoice). If archiving fails at issue, the row is kept, a warning is logged, and the PDF is made on first download.
  The PDFs carry only the school name and the payer's name, never a payment reference or an internal note.
- Routes: `platform.pembayaran.*` (including `platform.pembayaran.tagihan.pdf` and `platform.pembayaran.kuitansi.pdf`)
  on the central host; `langganan`, `langganan.dokumen.tagihan` and `langganan.dokumen.kuitansi` on school hosts.
- The staff banner of D-232 is shared as `subscriptionBanner`, so a page prop named `subscription` cannot hide it.
- Home billing overview (`PlatformDashboard::billing()`, R9 c1) reads only the central `subscriptions` and
  `subscription_payments` tables with aggregate queries, never a school database. Its "today" and "this month" use
  the platform zone (`platform.locale.default_timezone`, else `BillingClock::FALLBACK_ZONE`), at most one day from a
  school's own day; "this month" sums confirmed payments by `decided_at`. Links appear only when their route exists.

## D-234 — Subscription reminders and the trial at provisioning (2026-12-19)
Status: accepted (R9). Builds on D-231 and D-233.
Decision:
- `spmb:subscriptions:remind` runs daily at 07:05 (`onOneServer`, `withoutOverlapping`) and queues one job per due
  subscription on the `messages` queue. A subscription is due on each day in `platform.subscription.reminder_days`
  before its end date, counted in the school's calendar days.
- A listener on `SubscriptionStatusChanged` announces grace, read_only, suspended and archived, and active after a
  lapse. A trial start and a renewal are not announced. A queued job whose status no longer matches is skipped.
- At most one reminder per (subscription, day): the row in `subscription_reminders` is written first, then each
  channel's outcome is filled in. A status change on a day that already had a reminder is not announced again.
- Recipients: active Super Admins with an email, plus `school.identity.email` and `school.identity.whatsapp`. The email
  is in plain Indonesian. WhatsApp follows `platform.whatsapp.driver`: `none`, `fake` (tests and demo), or `fonnte`,
  which is not built yet and counts as `none` with a warning; no real Fonnte call is ever made.
- The provisioning step `plan` starts a trial from today for `platform.subscription.trial_days` days through
  `SubscriptionChanges::start`. With 0 days no trial starts and the Platform Admin starts the subscription by hand.
  A retried run leaves an existing subscription unchanged.
## D-235 — Public website (Situs): routes, data and the module switch (2026-12-19)
Status: accepted. Stage R10. Builds on D-072, D-103…D-105, D-109, D-149.
Context: the rewrite needs the public pages of a school back, as a switchable module, without breaking the public
form of R11 (same layout, own `daftar` route) and without hard-coding any school.
Decision:
- Two switchable modules (Pennant, limited by `plan.modules`, on by default): `situs` (Situs sekolah) and `analitik`
  (Statistik pengunjung, D-236). Neither is core.
- Route names (each also `en.<name>` and `ar.<name>`, slugs stay Indonesian): `beranda` (`/`, in routes/web.php,
  served even when Situs is off, with only the identity and the register button then), `situs.persyaratan`
  (`/persyaratan`), `situs.jadwal` (`/jadwal`), `situs.tanya-jawab` (`/tanya-jawab`), `situs.panduan`
  (`/panduan-pendaftaran`; `/panduan` belongs to Panduan, R20). These four are module routes: 404 when Situs is off.
- SEO routes of every school host, outside the module gate and without the `web` group (no session, no cookie):
  `situs.sitemap` (`/sitemap.xml`), `situs.robots` (`/robots.txt`; `public/robots.txt` is removed so the web server
  does not answer it for every host), `situs.gambar-bagikan` (`/aset/situs/gambar-bagikan.png`, built with GD from
  the branding, cached in the school's storage).
- Data: questions and answers in `site_qna_items`, ticker messages in `site_news_items` (text, optional link and
  date window); both keep `<col>`, `<col>_en`, `<col>_ar` columns like the R8 tables and are audited. The setting
  `site.ticker.text` is dropped (`site.ticker.enabled` stays); the popup stays in `site.popup.*` settings and its
  version is a hash of its content, so a changed popup shows again once.
- The site chrome reaches the layout as the `site` page prop with the existing `SiteChrome` shape
  (`resources/js/components/public/types.ts`), so `PublicLayout` keeps its props and R11 uses it unchanged. "Daftar"
  buttons and document example links appear only when `Route::has()` finds R11's routes.
Consequences: the admin pages for these tables and settings are R16. Translated fields fall back to Indonesian;
`plan.languages` and `school.languages` decide which languages exist (Locales).

## D-236 — Visitor counting without personal data (2026-12-19)
Status: accepted. Stage R10. Implements D-106 and D-149 for the rewrite.
Decision:
- A terminable middleware of Analitik counts a request only when it is a public page (`PublicRoute::isPublic`), the
  response is 200 HTML, the visitor is not a bot (user agent list) and nobody is signed in. Nothing about the visitor
  is stored: no IP, no cookie. A one-way hash of IP + browser + a salt that changes every day (kept in the school's
  cache) goes into a per-school Valkey set for that day only (expires after two days); a new member counts one
  visitor.
- Counters (page views, visitors, views per page path, referrer host, device class, language) are buffered in
  Valkey per school and written in batches by the queued job `App\Modules\Analitik\Jobs\FlushVisits` (scheduled per
  school where Analitik is on) as additive upserts into `analytics_daily` and `analytics_daily_breakdowns`.
- The footer counter (today, this month, total) reads those tables, cached for a few minutes, while
  `analytics.footer_counter` is on and Analitik is on.

## D-237 — Public site chrome and home page content (2026-12-19)
Status: accepted. Stage R10. Builds on D-103…D-105 and D-235.
Decision:
- Popup: home page only (D-104), shown once per version (`version` = crc32 of the stored title, body, image and
  link; remembered in `localStorage`, no cookie). The body is Markdown turned into HTML with raw HTML stripped and
  unsafe links blocked, then limited to an allowlist of tags. `frequency` is always `once` and the ticker interval is
  5000 ms (D-103): neither has a setting. The admin preview (`?popup=pratinjau`) is R16. (Changed by
  D-264: both have a setting.)
- Footer links (`site.footer_links`): a list of `{label, href, external}`; internal links start with a single `/`,
  external links are http(s); links to a Situs page missing from the menu are hidden and Situs links follow the
  visitor's language. Empty: Tanya jawab and Panduan, when the menu shows them.
- `site.home_sections`: a JSON list; each entry is a type string or `{type, enabled?, title?, body?}` with `type` in
  `waves | dates | steps | photos | text`; `title`/`body` are a string or `{id, en?, ar?}` (Indonesian fallback);
  `body` only for `text`, plain text with line breaks. Order kept; unknown types, broken entries and repeats of
  non-text types ignored; `enabled: false` hides an entry; at most 12. Nothing recognised: `["waves", "dates",
  "steps", "photos"]`. A band with nothing to show is skipped; while Situs is off only the hero shows.
- Requirements page: a document shows when it is due at some point (`due_self`, else `due_assisted`); example-file
  links use R11's route `berkas.contoh` (`GET /contoh-berkas/{documentType}`, the document type id;
  `PersyaratanDocumentData::EXAMPLE_ROUTE`) and show only while that route exists.
- Waves: the quota shows when it is above 0 (no setting hides it; `online_quota` never shows). Test dates come from
  the Tes module later; until then the test stage reads "Belum ditentukan".
Consequences: R11's example download is `berkas.contoh` (merged); a rename changes the constant. R16 adds the admin pages
and, if wanted, settings for popup frequency and ticker interval.

## D-238 — Visitor counting details (2026-12-19)
Status: accepted. Stage R10. Refines D-236.
Decision:
- The daily salt and the visit buffer live on the default (non-evicting) Valkey connection under `<schoolId>:analitik:`,
  not in the evicting school cache, so no counts are lost; the salt is random per day, the hash set expires after two
  days. One Lua script per visit updates the buffer.
- Counted: GET, status 200, full HTML (`Sec-Fetch-Dest` document or empty) or an Inertia navigation; never partial
  reloads, prefetch/prerender, HEAD, signed-in users or bots (empty or non-`Mozilla/` user agent, plus a bot list).
- Breakdowns: page = route name without the `en.`/`ar.` prefix; referrer = external host, lowercase, without
  `www.`, `langsung` when there is none, same host not recorded; device = mobile, tablet or desktop; language = the
  page locale. Values at most 191 characters, at most 50 distinct values per day and dimension, the rest `lainnya`.
- Days follow the school's display time zone. `analitik:flush` runs every five minutes per school (one server) on the
  `low` queue, one tenant transaction per run; on failure the pending buffer is kept and retried.
- The footer counter is hidden while the total is 0 (a new site shows no row of zeros); cached per school for five
  minutes and cleared after each flush.

## D-239 — Search engines and the share image (2026-12-19)
Status: accepted. Stage R10. Builds on D-149 and D-235.
Decision:
- Every public page sends a `seo` prop (title, description, canonical, hreflang alternates with `x-default`, robots,
  share image, JSON-LD); `app.blade.php` writes robots and alternates itself only when a page sends none or SSR is
  off, so no tag appears twice. Titles never repeat the school name.
- Indexing only in production, only on the school's primary domain and only for the sitemap pages and the
  registration form (`pendaftaran.formulir`); other environments, alias hosts and every other public page (the
  form's finish page, later status pages) answer `noindex, nofollow`; canonical links point to the primary domain. `sitemap.xml` (pages that are on, in every
  site language) and `robots.txt` are built per school and cached for an hour.
- Share image: the uploaded one when set, else a 1200×630 PNG drawn with GD (school colour, name, tagline) in
  DejaVuSans-Bold from `resources/pdf/fonts` (no new dependency), stored at `situs/gambar-bagikan/<hash>.png` on the
  school disk; the hash covers everything drawn plus a version constant, so a settings change draws a new image.
Consequences: R16 (site settings) needs no cache clearing for the image; changing the drawing raises the version.

## D-240 — Applicant schema, modules and shared seams (2026-12-19)
Status: accepted (stage R11). Applies D-008, D-120, D-126, D-161, D-228 and plan §6.2.
Decision:
- Two core modules (always on): `pendaftaran` (`app/Modules/Pendaftaran`: public form, drafts, submit, counter,
  duplicates, closing rules) and `berkas` (`app/Modules/Berkas`: upload service and storage; the staff queue is R13).
- Tables follow `docs/data-dictionary.md` C.3/C.4: `students`, `guardians`, `registrations`, `registration_history`,
  `consent_records`, `registration_counters`, `student_documents`, `student_document_versions`, `upload_drafts`, plus
  `registration_drafts` (D-241). `registrations` also keeps `form_definition_id` (the version the applicant used,
  D-228) and `custom_fields` jsonb (values of a school's own fields). No occupation, education or income column
  anywhere outside the R20 interview tables (D-126, D-161).
- Blind indexes: `App\Support\Security\BlindIndex` — HMAC-SHA256 of the normalised value (digits only) with a
  per-school key `HMAC-SHA256(school uuid, BLIND_INDEX_KEY)`, first 32 hex chars. `BLIND_INDEX_KEY` is a new
  environment key (generated secret in `deploy/app.env.example`; tests derive a fixed one). NIK, NISN and KK number
  of the student and NIK of each guardian are `encrypted` casts with `*_bidx` columns set by the model on save.
- Turnstile: `App\Platform\Security\Turnstile\TurnstileVerifier` (interface) with `CloudflareTurnstileVerifier`
  (HTTP, `platform.turnstile.secret_key`) and `FakeTurnstileVerifier` (`TURNSTILE_FAKE=true` in local and testing;
  the token `fail` fails). A form asks for it only when `registration.turnstile` is on and both platform keys exist,
  so other public forms (Cek Status in R12) reuse the same verifier.
- Subscription gate: `App\Modules\Pendaftaran\Contracts\RegistrationGate` (`allows(): bool`, `reason(): ?string`)
  bound to `OpenRegistrationGate` (always allowed). R9's subscription class binds it instead.

## D-241 — Form drafts and the applicant access seam (2026-12-19)
Status: accepted (stage R11). Refines D-146.
Decision:
- Starting the form creates a `registration_drafts` row with a random token (32 bytes); the token lives only in the
  server session (D-146) and the row stores its SHA-256. Each step is saved on "Lanjut" (and autosaved) as JSON in
  the draft; uploads belong to the draft (`upload_drafts.registration_draft_id`). A draft resumes while the session
  lives (idle limit `registration.applicant_session_minutes`); afterwards it cannot be reached and
  `pendaftaran:drafts:prune` (hourly) deletes rows and files older than `registration.draft_retention_hours`
  (new setting, default 24, 1–168, `pengaturan.pendaftaran`).
- Submit moves the draft into `students`, `guardians`, `registrations`, `consent_records`, `student_documents` and
  versions, issues the number and records history in one transaction; a failure uses no number and keeps the draft.
- The private access link: `App\Modules\Pendaftaran\Access\ApplicantAccessToken` — `issue(Registration): string`
  stores only the SHA-256 in `registrations.access_token_hash` (a new issue replaces the old, audited without the
  value) and `find(string): ?Registration`. The finish page shows the number and the link once (one-time session
  value); R12 adds `/tautan/{token}`, Cek Status and the card on this seam. No separate token table.

## D-242 — Race-safe registration numbers (2026-12-19)
Status: accepted (stage R11). Implements D-031, D-144 and D-226.
Decision:
- `App\Modules\Pendaftaran\Numbering\RegistrationNumberStrategy` chosen by `registration.number.strategy`
  (`pattern` → `PatternNumberStrategy` on `Support\NumberPattern`). The counter row of the scope (`year:<id>` or
  `all`) is created with `INSERT … ON CONFLICT DO NOTHING` and incremented with `SELECT … FOR UPDATE` inside the
  submit transaction, so a rolled-back registration uses no number; `registrations.registration_number` is unique as
  a last guard. `{G}` and `{K}` are the wave number and class code at issue (frozen in `initial_wave_number`,
  `initial_class_code`).
- When the next counter value no longer fits the pattern's digits, online registration closes with the reason
  "nomor habis" (D-146) until staff change the format.

## D-243 — Closing rules, wave quotas and duplicates (2026-12-19)
Status: accepted (stage R11). Implements D-045, D-047, D-146; decides R8's open point on class quotas.
Decision:
- The public form is open when, in order: `registration.online_open` is on; the `RegistrationGate` allows it; there
  is a current academic year; an active wave of that year is open now in the school's time zone; the wave is not
  full; `plan.applicants_per_year` is not reached; the number sequence is not full. The closed page names the first
  failing reason and, when known, the next wave's opening time. The checks run again inside the submit transaction
  with the wave row locked, so two last applicants cannot both pass a quota.
- Wave quota (D-047): `close` counts the wave's registrations that are not cancelled or deleted; `online_limit`
  counts only `channel = public` ones against `online_quota`; `none` never closes. A full wave shows "Penuh" on the
  class choice and closing pages (`RegistrationWave::status(full: true)`).
- Classes have no quota in R11: a school that needs one asks, and it becomes a setting then (open point).
- Duplicates within the academic year by NIK, NISN (blind index) or normalised name + birth date never block and never
  reveal the other record: the registration is flagged `possible_duplicate` and the finish page shows a neutral hint
  to Cek Status.

## D-244 — Berkas upload service (2026-12-19)
Status: accepted (stage R11). Applies D-036, D-043, D-118, D-145 and plan §2.5.
Decision:
- `App\Modules\Berkas\Uploads\UploadService` stores files on the per-school `school` disk under `drafts/<draft id>/`
  and `documents/<registration id>/` with random names. The type is sniffed (fileinfo) and must match the
  document type's extensions; images (JPG, PNG, WebP) up to `documents.image_upload_limit_kb` are re-encoded with GD
  (longest edge `documents.image_max_edge`, quality `documents.image_quality`, metadata dropped) and must then fit
  `max_size_kb`; PDFs are kept as sent and checked against `max_size_kb`.
- `plan.storage_mb` counts the bytes of document versions and drafts; above it the upload is refused with a polite
  message. Files are never public: a preview is served by a temporary signed route (≤ 5 minutes) that also checks
  the draft in the session. Example files (`document_types.template_*`) download publicly when
  `template_enabled`. `berkas:prune` (daily) deletes files under `drafts/` that no row names.

## D-245 — Applicant session, Cek Status and the private link (2026-12-19)
Status: accepted (stage R12). Applies D-008, D-148, D-241.
Decision:
- `App\Modules\Pendaftaran\Applicant\Session\ApplicantSession` keeps the access to **one registration of one school**
  in the server session (registration id, school key, last request time; never the token, NIK or NISN). It is
  granted by Cek Status (registration number + date of birth), the private link `/tautan/{token}` (D-241's
  `ApplicantAccessToken::find`) and a successful submit, always under a new session id; it ends after
  `registration.applicant_session_minutes` without a request, or on "Keluar". Middleware `EnsureApplicantSession`
  guards the applicant's pages, sends an expired or missing access back to Cek Status and marks every answer
  `no-store, private` and `noindex`.
- Cek Status (`/cek-status`, three languages, RTL) posts to `cek-status.masuk`: Turnstile when
  `registration.turnstile` is on and the platform keys exist (same verifier as the form), 10 tries per minute per IP
  (right or wrong), one generic error that never says which part was wrong. The private link allows twice that per IP;
  a wrong token goes to Cek Status with the same generic error. The applicant can ask for a new private link on the
  status page: the old one stops working, the new one is shown once.
- Applicant routes are named `cek-status*` (allowed by the subscription gate's read-only mode) and live in
  `app/Modules/Pendaftaran/Applicant/Routes/` (loaded from the module's `Routes/public.php`); pages in
  `app/Modules/Pendaftaran/Pages/CekStatus/`.

## D-246 — The status page, corrections and uploads (2026-12-19)
Status: accepted (stage R12). Applies D-126, D-148, D-161, D-244.
Decision:
- `/cek-status/data` shows, in a fixed order and without switched-off modules or flow stages: progress, documents,
  schedule, announcements and the card (D-247). Schedule and announcements say "belum ada" until Tes (R14) and
  Pengumuman (R15) fill them. NIK and KK number are masked; income, occupation and education never appear (D-126,
  D-161). A cancelled registration is read-only.
- Corrections (`status_page.corrections_enabled`, default on): only address, RT/RW, region names, postal code,
  phones, phone owner and email (D-148); a changed region name clears its code; every change is audited with
  `AuditActor::guest()` and noted in the registration history.
- Uploads (`status_page.uploads_enabled`, default on): only for upload-kind types that are missing, rejected or
  "Perlu diperbaiki"; they go through R11's `UploadService` (a short-lived draft holder, `storeDraftUpload`, then
  `promote` into the registration in one transaction), so checks, re-encoding and the storage limit are the same.
  `UploadService` accepts only types shown in the form (`in_form`); recomputing the registration's document progress
  after an applicant upload is left to Berkas (follow-up). Corrections are noted in the registration history under
  the area `correction` (the changed keys).

## D-247 — Card tokens and the check page (2026-12-19)
Status: accepted (stage R12). Applies D-008, D-035, D-148.
Decision:
- Optional module `kartu` (`app/Modules/Kartu`, on by default, within the plan). Table `card_tokens` (data dictionary
  C.5): one active random token (32 bytes, base64url) per registration, reused until staff renew it (the old one is
  revoked). Events `card_issued`, `card_revoked`, `card_printed` are audited.
- The QR code is a vector SVG (bacon/bacon-qr-code) of the absolute `/kartu/<token>` URL only. `/kartu/<token>`
  (three languages, throttled, `noindex`, not cached) shows only state, number, name, class and wave, plus a link to
  the registration for signed-in staff with `pendaftar.view`; a revoked or unknown token shows one neutral answer.
- The card is available immediately or after "Sudah diperiksa" (`card.available_when`); staff with `kartu.cetak`
  can always print and renew it, except for a cancelled registration. The first download by the applicant issues
  the token (`card_issued`, guest actor); a download itself is not logged; the token never enters the audit log. The
  check page has three answers: valid, cancelled, and one neutral "not valid" (HTTP 404) for revoked and unknown
  tokens.
- Staff routes `kartu.cetak` (`/pendaftar/{registration}/kartu`) and `kartu.baru` (POST, renew); the settings page
  "Kartu dan halaman status" (`/pengaturan/kartu`, `pengaturan.pendaftaran`) edits `card.available_when`,
  `card.note` and the two `status_page.*` switches.

## D-248 — The card PDF (2026-12-19)
Status: accepted (stage R12). Applies D-035, D-170, D-194.
Decision:
- The card is a `PdfDocument` of type `card` rendered by R4's `PdfRenderer` on `pdf.engine.card` (Gotenberg, mPDF or
  the browser's print page in the download context), template `resources/pdf/kartu/card.blade.php`: top half of A4
  with a cut line, black on white, 3×4 photo box (current non-rejected file of the `show_on_card` type, else "Tempel
  pas foto"), number, name, birth, class, wave, `card.note` and the QR code. Without an available card the
  applicant's download returns to the status page with a warning. Table column widths in PDF templates are
  percentages (html-to-pdfmake, used by the browser engine, cannot read millimetre widths on cells).

## D-249 — Applicant access hardening (2026-12-19)
Status: accepted (stage R12). Applies D-245…D-248, plan §9.3.
Decision:
- Named limiters per IP address in the school's own cache, registered lazily (after the rate limiter resolves, so
  the per-school cache prefix is in place): sign-in `cek-status-masuk` 10 a minute (right and wrong tries count), the
  private link `cek-status-tautan` 20 a minute, a new link `cek-status-tautan-baru` 5 a minute, the card check page
  30 a minute. Over a limit the applicant gets a friendly "wait a minute" note on the page, not an error page.
- Every applicant page and the check page answer `Cache-Control: no-store, private` and `X-Robots-Tag: noindex,
  nofollow`; the private link also sends `Referrer-Policy: no-referrer`. The check page has no canonical or hreflang
  links (they would repeat the token).
- Leak tests: the session of one registration never reads, edits, uploads to or downloads the card of another
  registration or another school (also with equal ids on two schools and alternating hosts in one Octane worker),
  never reaches staff pages, and no applicant prop carries income, occupation or education. Every applicant and card
  route has an isolation case.
- Page props of public pages never use the name `urls` (it would replace the shared prop the public layout reads).
## D-250 — Data Pendaftar list and the dashboard summary (2026-12-19)
Status: accepted (stage R13). Applies D-126, D-161, D-243.
Decision:
- Data Pendaftar (`/admin/pendaftar`, permission `pendaftar.view`) lists the current academic year by default. Search
  matches the registration number, the normalised name (`name_key`) or a full NISN through its blind index; it never
  searches NIK or KK. Filters use the kit format `filter[tahun|gelombang|kelas|status|berkas|ganda]`; sort is
  `-daftar` (default), `daftar`, `nama` or `nomor`; rows per page come from `staff.list_page_size` (default 25,
  10–100). The list and the export share `RegistrationFilters` and `RegistrationQuery`.
- A possible duplicate (D-243) shows only a quiet "Mungkin ganda" badge and a filter; it never names the other record
  in the list.
- The staff dashboard shows this year's registration counts (total without cancelled, today, per status and document
  status, possible duplicates) only to staff with `pendaftar.view`; every number links to the filtered list. Counts
  only, no names.

## D-251 — Staff changes with reasons, frozen numbers and wave quotas (2026-12-19)
Status: accepted (stage R13), changed by D-255 (masking removed, full waves pass with a warning). Applies D-126,
D-161, D-243; decides how staff correct a registration.
Decision:
- The registration detail page (`/admin/pendaftar/{id}`, `pendaftar.view`) has Data, Berkas and Riwayat tabs and a
  quiet possible-duplicate note with links. Staff without `pendaftar.edit` see NIK, NISN, KK and the parents' NIK
  shortened to the last four digits; staff who may edit see them in full. Income, occupation, education and
  dependants never appear on these screens.
- Every staff change needs a reason of 5–500 characters: data edits and class or wave moves and cancel and restore
  (`pendaftar.edit`), delete (`pendaftar.delete`). Data edits use the public form's field rules (R11 `FieldRules`)
  only for the fields that changed and the fields that depend on them, so older incomplete registrations can still be
  corrected.
- Each save writes one `registration_history` row per changed area (the field labels, never the values) next to
  the model audit. A change of NIK, NISN, name or birth date runs duplicate detection again and refreshes
  `possible_duplicate` on this registration and on those it used to match.
- The registration number never changes, nor do the `initial_*` values. A move needs an active wave of the same
  academic year with room: the wave row is locked; `close` counts every registration, `online_limit` only the public
  channel (D-243). Cancelling keeps the record; restoring returns the status before cancelling (from the history)
  and checks the wave quota again; deleting is a soft delete with a reason and refreshes the duplicate flags. A
  cancelled registration cannot be edited or moved until it is restored.
- Class quotas stay per wave: no interview answer asks for class quotas, so D-243's open point stays open.

## D-252 — Data Pendaftar export (2026-12-19)
Status: accepted (stage R13). Applies D-126, D-161.
Decision:
- Staff with `pendaftar.export` download the filtered list as XLSX (default) or CSV with OpenSpout (MIT), named
  `data-pendaftar-<Y-m-d>`, at most 10 downloads a minute. Columns come from a whitelist (`ExportColumns`): academic
  year, number, full name, sex, birth place and date, NISN, wave, class, origin school and its NPSN, graduation year,
  phone and its owner, channel, registration time, registration status, document status, possible duplicate. NIK,
  KK, guardians, custom fields and every D-126 field are never exported; a test proves it.
- CSV cells that start with `=`, `+`, `-` or `@` are prefixed so spreadsheets do not run them as formulas.
- Each download writes one audit row with the new `exported` event (`AuditEvent::Exported`; the event CHECK of both
  audit tables is rebuilt): format, filters, whether a search was used (never its text), sort and row count; no
  personal data.

## D-253 — Berkas queue, checks and paper receipts (2026-12-19)
Status: accepted (stage R13). Applies D-036, D-043, D-244.
Decision:
- Periksa Berkas (`/admin/berkas`, `pendaftar.verifikasi`) lists registrations with a document waiting for a check
  first (oldest upload first), then the others, complete ones last; cancelled registrations are left out. Filters by
  type, status and wave; search by number or name; `?buka=<id>` opens one registration's documents on the same page.
  The same panel is the Berkas tab of the registration detail page.
- A check ends as `diterima`, `ditolak` or `perlu_diperbaiki`; the last two need a reason the family sees. Paper
  document types are noted as received (with an optional note), not checked. Staff may replace a file: a new
  version with `uploaded_by` = the staff member and status `diunggah`, which clears the earlier check
  (`UploadService::storeStaffVersion`).
- `document_status` is computed by `DocumentProgressCalculator`, in order: `incomplete` (a required type due at
  registration is missing, rejected or needs a fix), `pending` (a document waits for a check), `to_follow` (a type
  due at re-registration or allowed later is outstanding), `complete`. The due moment is `due_assisted` for assisted
  registrations and `due_self` otherwise; a type already accepted in another registration of the same student counts
  as done.
- Every action writes a history row in area `berkas` (`<code>:<status>`, the note as reason) and the model audit; a
  change of `document_status` writes a row in area `document_status`.
- The paper receipt (PDF type `receipt`, R4 renderer) has the school header, lists received documents only and
  prints `staff.receipt_note`; it has no receipt number. Previews use signed relative links valid for five minutes
  for staff with `pendaftar.verifikasi` or `pendaftar.view`; files stay on the private per-school disk.

## D-254 — Backup form for staff (2026-12-19)
Status: accepted (stage R13). Applies D-047, D-243; keeps R11's open point on class quotas.
Decision:
- Staff with `pendaftar.create` register a family at `/admin/pendaftar/tambah` ("Tambah pendaftar"). It uses the
  public form's field and statement sections with the same validation, numbering, duplicate flag and consent; there
  is no upload step, no review step and no Turnstile. Staff tick the class statements as agreed with the family, or
  one "data benar" box when the class has none. The method question defaults to "Dibantu" when the school asks it.
- The registration gets `channel = admin`; the audit actor is the staff member and the first history row has
  `changed_by` set to them (`SubmitRegistration::submitForStaff`). Documents follow from the detail page or Periksa
  Berkas; staff-only fields are filled on the detail page.
- Staff can always register at school (D-047): `RegistrationAvailability::forStaff()` ignores the online switch and
  never counts a wave as full, in either quota mode. The gate, a current academic year, an open wave, the plan limit
  (`plan.applicants_per_year`) and the number sequence still apply; when one fails the page names the reason and the
  next opening.
- Moving a registration into another wave (D-251) still checks that wave's quota: the owner may say otherwise.
  (Changed by D-255: a move may pass with a warning.)
- Classes have no quota (D-243 open point): no interview answer asked for one, so quotas stay per wave. (Changed by
  D-255: an optional quota per class.)

## D-255 — Owner answers on quotas, plan limit, read-only and staff views (2026-12-19)
Status: accepted (owner, interview round 7, `docs/interview/round-07.md`). Changes D-251, D-254; decides D-243.
Decision:
- R7-1: staff may move or bring back a registration into a wave that is full; the change goes through and the page
  warns that the wave is now over its quota (D-047: staff can always register at school).
- R7-2: each class may have an optional quota (`class_types.quota`, empty = no limit) for the current academic year,
  counting registrations that are not cancelled or deleted. A full class shows "Penuh" on the public form, cannot be
  chosen online and refuses a sent registration (row lock, like the wave quota). Staff (backup form, class moves,
  restore) pass it with the same warning as for waves.
- R7-3: the plan's yearly applicant limit (`plan.applicants_per_year`) keeps blocking every registration, staff ones
  included.
- R7-4: cancelled (and deleted) registrations do not count toward the plan's yearly limit, as for wave quotas.
- R7-5: in read_only (D-232) applicants keep correcting data and uploading files on Cek Status (R12 behaviour stays).
- R7-6: every staff member who may open a registration sees NIK, NISN and KK in full (the masking for staff without
  `pendaftar.edit` from D-251 is removed). Income and other D-126 data still never appear.
- R7-7: the backup form gets an optional upload step: staff may attach the files they hold; documents not uploaded
  stay missing and can be added later on the Berkas tab. The step shows only to staff with `pendaftar.verifikasi`
  while the Berkas module is on (as the Berkas tab); files are stored in the registration's transaction through the
  Berkas staff actions (history, audit, document status), and a refused file saves nothing. A staff file stored in a
  transaction that rolls back is deleted from the school disk (`UploadService::storeStaffVersion`, `afterRollBack`).

## D-256 — Test module: tables and one place for seat changes (2026-12-24)
Status: accepted (stage R14). Applies D-059, D-063, D-064, D-121.
Decision:
- Scheduling is the optional module `tes` (`app/Modules/Tes`) with five tenant tables: `test_rooms`, `test_holidays`,
  `test_sessions`, `test_assignments` (one current seat per registration) and `test_schedule_changes` (append-only).
  Attendance and scores join the same module in R15.
- Two permissions: `tes.atur` (rooms, calendar, sessions, generator, automatic scheduling, settings; Admin Sekolah and
  Super Admin) and `tes.kehadiran` (participants, history, one applicant's seat; also Panitia and Petugas Tes).
- **Only `Seats\SeatService` changes a seat** (`place`, `move`, `remove`). One tenant transaction locks the
  registration row, then the session row, and writes the seat, the history row, one audit event on the registration
  (`test_allocated`, `test_assigned`, `test_moved`, `test_removed`) and `registrations.test_status` with its history.
  Two requests for the last seat can therefore not both succeed; UNIQUE (`session_id`, `seat_number`) is the second
  guard. A seat gets the lowest free number of its session.
- A seat of an applicant who was present or has finished is never moved or taken away.
- Cancelling or deleting a registration frees its seat in the same transaction (`Observers\FreeSeatOnCancel`).
  Bringing the registration back does not return the seat: someone else may have it, so staff schedule again.

## D-257 — Test sessions, holidays and the session generator (2026-12-24)
Status: accepted (stage R14). Applies D-059, D-061.
Decision:
- A session belongs to an academic year and a room, optionally to one wave, with a date, start and end time and a
  number of seats that defaults to the room's capacity. Times are the school's own clock (`time` without a zone).
- No session on a test holiday, and no two sessions in one room at overlapping times. An inactive session still
  occupies its room, a deleted one does not, and one session may start when another ends.
- The number of seats can never go below the seats already taken. Changing the date, time, room or wave of a session
  that has participants needs an explicit confirmation, because their schedule changes with it.
- A room is deleted only when no session uses it; otherwise staff switch it off. A date with a session cannot become a
  holiday. Holidays are added one by one or as a named range of at most 60 days.
- The generator combines weekdays, time slots and rooms over a date range. The preview writes nothing and names every
  skipped session with its reason (holiday or overlap); creating computes the list again with the rooms locked, so a
  second run adds nothing twice. It leaves one audit event (`sessions_generated`), not one per session.

## D-258 — Automatic scheduling (2026-12-24)
Status: accepted (stage R14). Applies D-060, D-063.
Decision:
- Applicants are placed by wave, then registration time, then id, each in the first session (date, start, id) of
  their own wave or open to every wave that still has a free seat. A session is never filled past its seats.
- Who takes part comes from settings: `tes.eligible_statuses` (at least one stays ticked) and
  `tes.require_complete_documents`. Applicants who already have a seat are left alone, so a run is safe to repeat.
- Staff see the plan first. The run is the queued job `AllocateTestSeats`: unique per school, one attempt, never two at
  once. It plans again when it starts and places through `SeatService`, so a change made in between is respected.
- The counts of the last run (no names) stay in the school's cache for the page.

## D-259 — The applicant sees the seat through a contract (2026-12-24)
Status: accepted (stage R14). Applies D-062, D-121; completes D-245 and D-247.
Decision:
- The status page and the registration card read the seat through `Pendaftaran\Applicant\Contracts\StatusSchedule`,
  which the Tes module binds to `Applicant\ApplicantSchedule`. Pendaftaran and Kartu do not know the Tes module.
- The answer is null while the module is off for the school. While `tes.schedule_visible` is off it says only "not
  visible" and holds no date, room or status, so no page can show them by mistake.
- Day, time, state and instructions follow the page language (instructions fall back to Indonesian); the card is always
  Indonesian. A waiting seat reads "Terjadwal" to the applicant, while staff see "Belum tes".
- Two leftovers of R12 and R13 are closed with it: the staff detail page links the card PDF and has a button for a new
  card, and an applicant's upload on the status page computes the registration's document status again.

## D-260 — Participant list, one applicant's seat and the schedule log (2026-12-24)
Status: accepted (stage R14). Applies D-059, D-061, D-064, D-151, D-155.
Decision:
- Peserta Tes (`tes.kehadiran`) is read only. It shows the seats of the current year per session, and in a second list
  the applicants without a schedule, marked when automatic scheduling would take them now. Cancelled and deleted
  registrations never appear. NIK, NISN and KK are neither shown nor searched. The link to an applicant's data needs
  `pendaftar.view`. Attendance follows in R15.
- One applicant's seat has its own page (`/admin/pendaftar/{id}/tes`): give, move or remove it. Moving and removing
  need a reason (5–255 characters); for the first seat the reason is optional.
- A full session (the tick "Tetap masukkan walau sesi penuh") and a move to an earlier or past date need `tes.atur`. A
  first seat is never given in a past session. Holidays and inactive sessions are not offered.
- A seat marked present or finished cannot be moved or removed, and a cancelled registration is read only.
- Riwayat Jadwal is read only. Changes of sessions or registrations deleted later stay readable and are marked so; a
  change without a staff member is shown as done by the system.

## D-261 — Riwayat: read only, protected fields removed on the server (2026-12-24)
Status: accepted. Stage R16. Refines D-126 and D-161.
Decision:
- `/admin/riwayat` (every audited change) and `/admin/riwayat/pendaftaran` (registration history of all applicants) need
  `audit.view`. No edit, delete or export.
- Fields covered by D-126 and D-161 (income and other interview data) are removed before the response, without a sign that
  they changed. Secrets and encrypted fields show "disembunyikan". NIK, NISN and KK are never readable here, because the
  audit log does not store them; long numbers in free text are masked for readers without `pendaftar.view`.
- Applicant names and registration numbers show with `audit.view`; the link to the applicant needs `pendaftar.view`.
- Search finds records by name or number, never by stored old or new values.
- Values are shown as readable text, never raw JSON. A type or field without a label gets a neutral Indonesian text,
  never a class or column name. A new audited model adds a case to `Riwayat/Support/RecordKind.php` and its labels.
- The sidebar marks only the closest menu entry as current (`SharedProps::menu()`).

## D-262 — Statistik: counts only, small groups hidden (2026-12-19)
Status: accepted. Stage R16. Refines D-111 and D-152.
Decision:
- `/admin/statistik` (optional module `statistik`, permission `laporan.view`) counts one academic year's registrations
  (`?tahun=`, otherwise the current year) by wave, class, status, origin school and home region, with summary tiles. It
  uses the query of Data Pendaftar, so deleted registrations never count. No names, numbers, income or other D-126
  data.
- A group of one or two shows as "< 3", on the page and in the CSV; the real number never leaves the server. Zero stays
  zero. Hidden groups come last in name order. Totals stay exact, so when only one group is hidden, staff with
  `laporan.view` can still work it out from the total; accepted, because it is a count without personal data.
- CSV per breakdown with `laporan.export`, built inside the request (one row per group).

## D-263 — Staff guides per role inside the dashboard (2026-12-19)
Status: accepted. Stage R16. Refines D-097, D-163 and D-205.
Decision:
- `/admin/panduan` (core module `panduan`) lists the reader's own guides with a search over every guide they may read
  (`?cari=`); `/admin/panduan/<peran>` shows one role's guide. No permission: staff read the guides of their own roles,
  Super Admin reads all, another role's guide answers 404.
- A guide is the intro `Guide/peran/<role>.md` plus the guide sections of the modules that are on
  (`Module::guideSections()`), limited to the role and, when a section names a permission, to its holders. Texts are
  Markdown files in the repository, the same for every school; `{nama_sekolah}` and `{nama_singkat_sekolah}` are filled in.
- Raw HTML in a guide file is stripped and unsafe links are dropped. `[text](route:<name>)` links to a named route and
  becomes plain text while that route does not exist. A new page brings its guide text in the same change.

## D-264 — Situs admin and the settings behind it (2026-12-24)
Status: accepted. Stage R16. Refines D-009, D-053, D-103, D-104; changes D-237 (popup frequency and ticker interval now
have settings).
Decision:
- Pages under `/admin/situs` for `situs.kelola`: Beranda, Persyaratan dan jadwal, Tanya jawab, Berita singkat, Popup,
  Menu dan kaki halaman. Every change is audited through the settings store or the model.
- Ticker: `site.ticker.interval_seconds` (3–30, default 5).
- Popup: `site.popup.frequency` (`once` per version, `daily`, `always`), `site.popup.starts_at`/`ends_at` (both ends
  included, empty = no limit) and `site.popup.button_label` (part of the version). `site.popup.link_url` may be a full
  web address or a page of the site itself (`/jadwal`), never `//host`.
- Preview: `/?popup=pratinjau` shows the stored popup even when it is off or outside its dates, only to signed-in staff
  with `situs.kelola`; anyone else gets the normal page.
- `site.menu` decides which pages the menu shows (the home page always does). A page left out stays open, in the sitemap
  and in links; to close a page, switch its feature off.
- Popup rules: the end is after the start; switching it on needs a title, text or picture; a button text needs a link.
  Times are entered in school time and stored in UTC. The picture is saved as soon as it is chosen (at most 5 MB); the
  preview shows the last saved popup.
- Questions are grouped by topic; topics and the questions in a topic can be reordered. A topic is text on each
  question, compared without regard to capitals; renaming it changes all its questions and joins a topic that already
  has that name.
- News: at most 160 characters, link rule as for the popup, both dates included in the school's time zone; shown to staff
  as tampil, dijadwalkan, sudah lewat or disembunyikan.
- Indonesian text is required once English or Arabic is filled in.
- `site.footer_text`, `site.requirements.intro` and `site.schedule.intro` are plain text per language with the usual
  Indonesian fallback; an empty intro shows the standard sentence.
- Beranda edits `site.home_sections` (order, shown or hidden, own title; a section of school data once, free texts may
  repeat and need a body; 12 at most) and `site.seo.*`. The hero is always first and always shown.
- Persyaratan dan jadwal edits only the two intros; the rest of those pages comes from Pengaturan and the page links
  there.
- Menu dan kaki halaman edits `site.menu`, `site.footer_links` and `site.footer_text`. A link to a page that visitors
  cannot open yet stays stored and is hidden on the website; without links the default ones show; 12 links at
  most.

## D-265 — Visitor statistics page for staff (2026-12-24)
Status: accepted. Stage R16. Refines D-106, D-149 and D-236.
Decision:
- `/admin/pengunjung` (`analitik.view`) reads only the daily totals and breakdowns; no personal data is stored or shown.
  It shows tiles, a daily chart with a table, and breakdowns by page, origin, device and language.
- The range is in the address (`rentang=7|30|90|tahun|pilih`, with `dari` and `sampai`): 30 days by default, at most 366
  days, in the school's time zone. "Tahun ini" is the calendar year, not the academic year. An invalid own range shows a
  message and the last 30 days.
- Visitors over a range are the sum of daily visitors (the hash changes every day), and the page says so.
- The comparison with the previous period shows only when counting had already started on its first day and that period
  has visits.
- `analytics.footer_counter` is changed on this page and needs `situs.kelola` as well, because it changes the public
  site; the catalogue now names that permission.
Open: the dashboard card of D-106 is not built, and breakdown rows have no retention period yet.

## D-266 — Daily security check, and new versions wait one day (2026-12-24)
Status: accepted (owner, 2026-12-24). Changes D-173, D-179 and D-202 (Renovate weekly). D-256…D-265 are reserved for
R14 and R16.
Context: Security problems in packages were looked for once a week, so a fix could wait up to seven days. Renovate
proposes fixes for direct packages only, while two of the three packages with advisories in December 2026 were
indirect. A weekly update PR also failed CI because it held npm versions a few hours old, which pnpm refuses.
Decision:
- **Daily audit**: `.github/workflows/audit.yml` runs `composer audit` and `pnpm audit` on `main` every day at 04:07
  WIB, and is the `audit` job of `ci.yml` (one definition for both). A failed daily run is the warning; GitHub
  notifies the account that owns the schedule. No bot issues or comments.
- **Renovate runs daily** (03:17 WIB). `schedule` in `renovate.json` keeps normal updates on Mondays (the whole day,
  because GitHub starts scheduled runs hours late), `updateNotScheduled: false` leaves open PRs alone on other days,
  and lock file maintenance moves to the first Monday of the month. Security fixes ignore the schedule.
- **One day old**: Renovate offers a new npm or Packagist version only when it is 1 day old, pnpm's own limit. Docker
  images, GitHub Actions and the runtimes in `stack.env` are not held: not every source publishes release times, and
  an update without one would wait forever.
- **Security fixes do not wait**: Renovate drops the delay for them and lists the fixed version under
  `minimumReleaseAgeExclude` in `pnpm-workspace.yaml`, so CI and the image build accept it. If the fix needs another
  package younger than a day, CI stays red until that package is a day old; then re-run the failed jobs.
- A red daily audit without a Renovate PR (an indirect package) needs a normal session: update the package within its
  allowed range, or its parent, and open a PR. Every fix still waits for the owner's merge and deploy.

## D-267 — PHP 8.6, TypeScript 7 and Oxlint now; staying current is the rule (2026-12-24)
Status: accepted (owner, 2026-12-24). Changes D-164 (PHP 8.5, TypeScript 6, ESLint) and the PHP part of D-201; refines
D-173, D-202, D-210 and D-266.
Context: Four hold rules kept PHP, Rector, TypeScript and PostgreSQL back. Two of them waited for another project to
catch up (typescript-eslint, rector-laravel), so old versions could stay for months. The owner wants no outdated
dependencies, and a code base that follows new versions and stays compatible.
Decision:
- **PHP 8.6 now**, without waiting for 8.6.2: `stack.env`, the image, CI and `composer.json` (`^8.6`). The
  `test-php-next` job and `PHP_NEXT_VERSION` go.
- **TypeScript 7 and Oxlint**: Oxlint does not need the TypeScript compiler's API, which stopped ESLint. ESLint, its
  plugins and `eslint.config.js` go. `.oxlintrc.json` keeps the rules that were active (including the React Compiler
  rules); the RTL rule of D-109 is a small plugin in `scripts/lint/spmb.mjs` and now covers every module file, not only
  pages. ESLint's `no-octal` has no counterpart: TypeScript already refuses such numbers.
- **Rector** brings its own Laravel rules since 2.9.5; the separate package goes.
- **Playwright** may be newer than the cloud image's Chromium: the config then uses the preinstalled one (D-210).
- **phpredis in the image** is compiled from its own source (`PHPREDIS_VERSION` in the `Dockerfile`, updated by
  Renovate): the PHP 8.6 images have no `pecl` command any more, which install-php-extensions needs for it.
- **PostgreSQL stays on 18** until 19.2 (D-201). It is the only hold: a new major needs every database moved.
Staying current:
- A hold rule in `renovate.json` needs a reason nothing else can solve and an end condition, and is listed under
  "Watch" in `docs/progress.md`. When a tool blocks an update for long, replace the tool instead.
- A new PHP minor is its own Renovate PR. `stack.env` drives every CI job and the image, so the whole suite runs on the
  new version before the merge. A session then raises `php` in `composer.json`, which gives Rector the new rules.
- An update that turns CI red gets a session that adapts the code in a PR of its own, which replaces the Renovate PR
  (Renovate overwrites changes on its own branches). It is not left waiting, and no test is skipped for it.
- The Monday session of D-202 may prepare that PR itself (owner, 2026-12-25): one per session, security updates first.
  It never merges, and leaves to the owner: new or replaced dependencies, hold rules, PostgreSQL majors and changes
  users would notice.
- Every merge still waits for the owner and green CI.

## D-268 — Attendance: how it is recorded (2026-12-25)
Status: accepted. Stage R15a. Refines D-061, D-064, D-151 and D-152 for the rewrite.
Decision:
- Attendance is a state of the test seat, so only `SeatService` changes it: `record()` (present, absent, finished, and
  "Belum tes" as undo) and `markRemainingAbsent()`. The registration's test status follows the seat, also backwards.
- Every change writes one audit event `test_attendance` on the registration, with session, seat and status before and
  after. The same status again changes nothing and writes nothing. The registration's own `updated` event is not written
  as well: it would say the same thing twice.
- The arrival time is set the first time someone is present (or finished) and stays when "present" becomes "finished";
  absent and undo clear it. Undo works on any day.
- "Tandai Sisanya Tidak Hadir" is refused until the session has ended in the school's time zone, and skips cancelled
  and deleted registrations.
- Someone who shows up at another session is seated there and recorded in one transaction, with the reason "Hadir di
  sesi lain" in the schedule log. The seat rules of D-151 apply unchanged: a full session and a move to an earlier date
  need `tes.atur`, a full session also an explicit tick. Someone already present or finished is not moved.
- Someone marked absent may be moved to another session; their status then goes back to "Terjadwal".

## D-269 — Attendance: pages, scan, card and sheet (2026-12-25)
Status: accepted. Stage R15a. Refines D-151 and D-153 for the rewrite.
Decision:
- Reading never records. A scan, a USB scanner or a typed number only shows who it is, with the photo; "Catat Hadir" is
  always a separate tap. This holds on the session page and on `/kartu/{token}`.
- One field takes every kind of input: a card link or token, or a registration number. From four characters a number
  matches anywhere, a shorter one only by its last digits; more than one match gives a list to choose from. NIK and NISN
  are never searched. A replaced card, a cancelled and a deleted registration are refused with the reason.
- The photo is served by its own route (`tes.kehadiran.foto`, permission `tes.kehadiran`, private and never cached).
- `/kartu/{token}` belongs to the Kartu module and stays usable without Tes: Kartu declares the contract
  `Kartu\Contracts\CardAttendance`, Tes binds it. It returns nothing for visitors, for staff without `tes.kehadiran` and
  while Tes is off, so the public page never says anything about attendance.
- A card scanned there records the applicant in their own session only; seating someone in another session is done from
  that session's page. Someone already present or finished is left as they are, so an old page cannot undo "finished".
- The attendance sheet (`tes.daftar-hadir`, PDF type `attendance`, engine setting `pdf.engine.attendance`) lists the
  session in seat order with the seat number that staff see on the screen. The file name holds the day and room only.

## D-270 — Attendance stays while an applicant has scores (2026-12-25)
Status: accepted. Stage R15b. Refines D-155 and D-268 for the rewrite.
Decision:
- A value needs a seat recorded present or finished. As long as an applicant has any value, their seat cannot go back to
  "pending" or "absent"; switching between present and finished stays free. The rule lives in `SeatService::mark()`, so it
  holds for the session page, the scanned card and "the rest was absent". Moving or removing a recorded seat was already
  refused.
- The way out is explicit: empty the draft values on Isi Nilai, or open approved values again first. An emptied draft does
  not count as a value. Deleting values silently together with the mark was rejected: a wrong tap would lose work.

## D-271 — Scores are not published yet (2026-12-25)
Status: accepted. Stage R15b. Refines D-155.
Decision:
- This stage has draft and approved only. "Umumkan" comes with the announcements (R17), which decide what parents see and
  when. The status `published` stays in the schema, the totals and "Buka lagi", so R17 adds an action, not a migration.
- Until then no page, link, card or PDF for parents holds a component, value, note or total, and scores change no
  registration status (`tests/Feature/Tes/Nilai/ScorePrivacyTest.php`).

## D-272 — Score totals and history (2026-12-25)
Status: accepted. Stage R15b. Refines D-123 and D-155.
Decision:
- Totals come from a `ScoreFormula` strategy chosen by `scores.formula.strategy`. The only one now is the weighted
  average: sum(score × weight) ÷ sum(weight) over the components with a value and a weight. A choice never counts.
- A choice (`grade_options`) has at most 30 characters, so "Sangat baik" fits; a component has 2 to 10 choices.
- `test_summaries` is derived. It is computed again after every entry, approval and reopening, and for the whole year when
  a component is added, deleted, switched, or gets another kind or weight. It is not audited itself; its status is that of
  the least advanced value.
- Each change of a value adds a version (`test_result_versions`, append-only). The audit log gets one event per applicant
  and save (`score_entered`, `score_approved`, `score_reopened`) with fixed keys, not one per box. Components are audited
  as settings are (record kind `komponen-nilai`).
- A save is all or nothing. Lock order: the academic year (shared by entry and approval, held alone by a component
  change), registrations by id, seats, results by id. A weight change can therefore never miss a value saved meanwhile.

## D-273 — Parents see scores only next to a result, and only when the school allows it (2026-12-25)
Status: accepted. Stage R17. Refines D-155 and D-271.
Decision:
- The switch is the option `show_scores` of the "announcement" stage in the admission flow, default off. It is not a second
  setting: what parents see at a stage already belongs to the flow.
- Scores appear on Cek Status only, under a visible selection result. All active components must be announced
  ("Umumkan nilai", `nilai.setujui`); half a set of scores is never shown. A cancelled registration shows none.
- Committee notes and recommendations are never sent to the page. Cards, the card PDF and `/kartu/{token}` hold no result
  and no score.
- Announcing a value does not send anything to parents by itself. With the switch off it only changes what staff see.

## D-274 — Outcomes are a table of the school (2026-12-25)
Status: accepted. Stage R17. Refines D-156 and D-169.
Decision:
- `result_outcomes` holds code, label per language, `is_placed`, order and an active switch. The migration adds the default
  rows (Diterima, Cadangan, Belum diterima) for new and existing schools; code never tests for a code, only for `is_placed`.
- An outcome in use keeps its code and `is_placed`, and is switched off instead of deleted. A switched-off outcome stays on
  results that have it and cannot be chosen again.
- A placed outcome needs a class; without a choice the child's own class counts. Other outcomes hold no class.
- `results.note` is one translated text for the next step, shown under every result.

## D-275 — A selection strategy only suggests (2026-12-25)
Status: accepted. Stage R17. Refines D-156.
Decision:
- `selection.strategy` picks a `SelectionStrategy`, which returns suggestions (outcome and reason) per registration. The
  only one now is `manual`, which suggests nothing.
- A strategy writes nothing. A result exists only after staff decide it, and a family sees it only after someone with
  `pengumuman.setujui` approved it. Scores on the results page are advice.

## D-276 — One visibility rule, and what editing does to a public announcement (2026-12-25)
Status: accepted. Stage R17. Refines D-156.
Decision:
- Visible = approved or published, and the publish time has passed. It is asked at query time everywhere (public pages,
  menu, sitemap, Cek Status). The hourly command `pengumuman:publish-due` only marks rows and fills
  `registrations.result_status`, so a late or failed run hides nothing and shows nothing early.
- Editing or returning an approved or public announcement makes it a draft again; its results go back to "approved", stay
  attached and disappear from Cek Status until it is approved again. The slug stays fixed once it was public.
- Only drafts are deleted; their results are detached, not deleted. The kind cannot change while results are attached.
- Lock order: announcement, registrations by id, results. Result events are logged on the registration.

## D-278 — AI connections are a central table, asked in turn (2026-12-26)
Status: accepted. Stage R18. Refines D-110 and D-168.
Decision:
- Connections live in the central table `ai_connections` (one row each, `api_key` encrypted). It replaces the planned JSON
  setting `platform.ai.providers`; the switch `platform.ai.enabled` stays. Only a Platform Admin manages them (`/koneksi-ai`).
- `App\Central\Ai\AiGateway` is the only way to an AI service: round robin over active connections, a failing one rests 5
  minutes, at most 25 seconds for one question. State is per platform.
- Prism (`prism-php/prism`, MIT) is used only behind the interface `AiConnector`, so tests bind a fake and never call a real
  service.
- A key never leaves the server: it is never a page prop, it is removed from error texts, and the audit log does not hold it.
- A new service or base address needs the key typed again. A base address must be https and public; the host is looked up
  before each request, internal addresses are refused and the request is fixed to the checked address.

## D-279 — Limits count AI answers only (2026-12-26)
Status: accepted. Stage R18. Refines D-110 and D-168.
Decision:
- Per school and day: the plan's `plan.ai_answers_per_day`. Per visitor and day: `asisten.visitor_daily_limit` (default 10).
  A place is reserved in one statement before the call and given back when no answer came.
- Quick choices and the Tanya Jawab search are never counted and go on when a limit is reached.
- Per minute and address: 6 questions and 30 quick choices, for all kinds, against floods.
- A visitor is a hash of address and browser with a secret and the date, so it cannot be followed to the next day.

## D-280 — What the AI may know (2026-12-26)
Status: accepted. Stage R18. Refines D-110.
Decision:
- The AI gets only text that is already public on the school's website, plus fixed rules: answer from this text only,
  refuse other topics, ask for no personal data, promise nothing about results. When it does not know, the visitor is sent
  to the committee.
- Long numbers and e-mail addresses are masked in the browser and again on the server before anything is matched, sent or
  stored. No applicant data is ever added.

## D-281 — The widget endpoints have no session (2026-12-26)
Status: accepted. Stage R18. Refines D-110 and D-170.
Decision:
- The two public endpoints run without session, cookie and CSRF token, and refuse requests that a browser marks as coming from
  another site. They change nothing except the question log and the counters.
- The last six AI messages of a chat (masked) stay in the school's cache for 60 minutes under a random id made by the server;
  the browser cannot send its own history. The browser keeps the chat in memory only.

## D-282 — Quick choices and the question log (2026-12-26)
Status: accepted. Stage R18. Refines D-110 and D-152.
Decision:
- At most 8 quick choices: a page of the website, a fixed answer, or WhatsApp of the committee. An empty setting means the
  built-in list, made from the pages that exist now. Sorting sends the exact full list and writes one audit entry.
- The question log holds the masked text, language and how it was answered; no address, no visitor key, no link to an
  applicant. It is deleted after `asisten.retention_days` (default 180) by one job per school each night.
