# Decision Log

Append only. Supersede rather than edit. Format: see `.claude/skills/spmb-docs`.

## D-001 — Core stack (2026-11-17)
Status: accepted
Context: Defined by Arumi Studios.
Decision: CodeIgniter 4, MySQL, Nginx, Ubuntu Server 24.04, Cloudflare Tunnel, SSH, Tailwind + Flowbite.
Consequences: PHP 8.3 (Ubuntu 24.04 default) is the target runtime; CI runs on 8.3.

## D-002 — Appstarter layout, framework via Composer (2026-11-17)
Status: accepted
Context: The repo started as the CI4 framework distribution with `system/` committed.
Decision: Use the appstarter layout; `codeigniter4/framework` is a Composer dependency in `vendor/`.
Consequences: Framework upgrades via `composer update`; `system/` removed from git.

## D-003 — Sole contributor, no AI attribution (2026-11-17)
Status: accepted
Context: Arumi Studios must be the only contributor on GitHub.
Decision: All commits authored by `Arumi Studios <arumiforge@gmail.com>`; no co-author or AI trailers in commits or PRs; enforced by `.githooks/commit-msg` and the `Commit policy` workflow. No `dependabot.yml` version-update PRs (they would add a bot contributor); enable Dependabot security alerts only.
Consequences: Dependency updates are done manually in regular maintenance commits.

## D-004 — One installation per school (2026-11-17)
Status: proposed (interview round 1, Q1)
Context: The product is white label and may be sold to other schools.
Decision: Single-tenant: each school gets its own deployment and database; branding and rules come from settings.
Consequences: Simpler security and data isolation (important for student personal data); updates rolled out per deployment.

## D-005 — Modular structure (2026-11-17)
Status: accepted
Decision: Features live in `app/Modules/<Name>` under namespace `Modules\`, with routes, permissions, menu, migrations, language files and guides per module; modules can be disabled.

## D-006 — Authentication and 2FA (2026-11-17)
Status: accepted (implemented in phase 1: Shield 1.4, TOTP service; login screen wiring pending)
Decision: CodeIgniter Shield for sessions, groups and permissions; custom TOTP action using `pragmarx/google2fa`; 2FA optional per user, enforceable per role by Super Admin; recovery codes.

## D-007 — Documents, export and QR libraries (2026-11-17)
Status: proposed
Decision: Dompdf (PDF), PhpSpreadsheet (XLSX import/export, CSV), chillerlan/php-qrcode (QR), CI4 Image + GD for resize/WebP.

## D-008 — Applicants have no account (2026-11-17)
Status: proposed (interview round 1, Q3)
Decision: Applicants check status, correct data and reprint the card with registration number + date of birth (rate-limited), plus a private link sent after registration.
Consequences: No password resets for parents; lower support load.

## D-009 — Light visitor analytics built in (2026-11-17)
Status: proposed (interview round 1, Q5)
Decision: Own `Analitik` module: page views, daily unique visitors (salted daily hash, no raw IP stored), top pages, referrers, device type. No third-party tracking script.

## D-010 — UI kit (2026-11-17)
Status: accepted
Decision: Tailwind CSS v4 + open-source Flowbite components; licensed Flowbite Pro templates (in `flowbite/`) used as markup reference. The repository stays private while it contains Pro source.

## D-011 — Release-based deploy through Cloudflare Access (2026-11-17)
Status: accepted
Decision: GitHub Actions builds a release, uploads it over SSH via `cloudflared access ssh` with a service token, and `deploy/activate.sh` links shared `.env`/`writable`, migrates and switches the `current` symlink. Manual trigger only.
Consequences: Server needs no GitHub access and no open inbound ports; rollback = repoint `current`.

## D-012 — Previous-school normalisation (2026-11-17)
Status: proposed
Decision: `ref_sekolah` table seeded from public Dapodik data at https://dapo.kemendikdasmen.go.id/ (SD, Central Java) or https://sekolah.data.kemendikdasmen.go.id/ (alternative source) and an XLSX import for MI and out-of-province schools; free-text fallback mapped later by admins.

## D-013 — Indonesian locale and staff-only accounts (2026-11-17)
Status: accepted
Decision: App locale `id`, time zone `Asia/Jakarta`, `codeigniter4/translations` for framework messages. Shield routes moved to `/masuk`, `/keluar`, `/verifikasi` (route names unchanged). Self-registration and magic-link login are disabled; staff accounts are created by an admin or `spmb:install`.
Consequences: Password reset for staff is done by an admin until email delivery is configured (magic link can be enabled then).

## D-014 — Roles are configuration, assignments are data (2026-11-17)
Status: proposed
Context: FR asks that Admin Sekolah can edit role permissions. Shield defines groups and the permission matrix in `Config\AuthGroups`; user ↔ role assignments and per-user extra permissions are stored in the database.
Decision: For launch, roles and their permissions are fixed in config (reviewed with the school); Admin Sekolah assigns roles and can grant individual extra permissions per user. A database-backed role editor is deferred.
Consequences: Changing what a role can do requires a release; adding a role is a small code change with tests (`AuthGroupsTest`).

## D-015 — Audit trail through model callbacks (2026-11-17)
Status: accepted
Decision: `audit_logs` table; models opt in with the `Auditable` trait (insert/update/delete with only changed columns as old/new JSON); explicit events via `service('audit')->log()`. Passwords, secrets and tokens are redacted.
Consequences: Writes that bypass models (raw query builder) are not audited — modules must write applicant data through models.

## D-016 — Two-factor storage (2026-11-17)
Status: accepted
Decision: `user_two_factor` table: TOTP secret encrypted with the app key, 8 single-use recovery codes stored as password hashes, last used time step stored to block code replay. Codes accepted within ±1 time step (30 s).
Consequences: Rotating `encryption.key` invalidates all 2FA setups — document in the key rotation procedure.

## D-017 — Proprietary licence for the repository (2026-11-17)
Status: accepted
Context: SPMB is a developer asset of Arumi Studios, sold/licensed to schools as a white-label product and worked on with outside collaborators. The root `LICENSE` was CodeIgniter's MIT notice inherited from the starter.
Decision: Root `LICENSE` is a proprietary "all rights reserved" licence (`LicenseRef-ArumiStudios-Proprietary`): use only under a written agreement with Arumi Studios; collaborators may use the code only for work for Arumi Studios and must keep it confidential; customer data belongs to the school; Indonesian law. `composer.json` uses `proprietary`, `package.json` uses `UNLICENSED` with `private: true`. Third-party licences are listed in `THIRD_PARTY_NOTICES.md`, including the MIT notice for files from the CodeIgniter starter.
Consequences: Every school deployment needs a signed licence/service agreement; collaborators need a written agreement covering confidentiality and ownership of their work (have a lawyer review both templates). Proof of the Flowbite Pro licence is kept by Arumi Studios outside the repository. ApexCharts v4 licence terms must be checked before launch.

## D-018 — Flowbite Pro as markup reference (2026-11-17)
Status: accepted (refines D-010)
Context: The user chose Flowbite Pro for the UI. The licensed templates (admin dashboard v2.2.0, landing pages v1.1.0) are Hugo sources in `flowbite/`.
Decision: Use them only as a markup reference: copy and adapt the minimum markup into `app/Views`, never publish Pro source or assets, never modify `flowbite/`. The repository stays private. Runtime uses only the open-source `flowbite` npm package. Tailwind source detection is disabled (`source(none)`) so `flowbite/` is never compiled into our CSS.
Consequences: Making the repository public requires removing `flowbite/` first (and from history).

## D-019 — Frontend build and white-label colours (2026-11-17)
Status: accepted
Decision: `@tailwindcss/cli` for CSS and esbuild for JS (`app.js` everywhere, `charts.js` with ApexCharts only on chart pages), output in git-ignored `public/build/`. The primary colour scale is derived in the browser from one `--brand` variable (`color-mix()` in `@theme`), set from `setting('School.primaryColor')`.
Consequences: No per-school CSS build; requires browsers with `color-mix()` (all evergreen browsers since 2023, same baseline as Tailwind v4).

## D-020 — Module registry, menus and guides (2026-11-17)
Status: accepted
Decision: Modules are discovered from `app/Modules/*`; enabled unless listed in `setting('Features.disabled')`; Pengaturan, Pengguna, Profil and Panduan are core. Each module may provide `Config/Routes.php`, `Config/Menu.php`, `Language/id/<Name>.php` and `Guide/<peran>.md` (`semua-petugas.md` applies to every staff role). Permission keys stay in `Config\AuthGroups` (one place, tested) rather than per-module files.
Consequences: A UI to switch modules (`sistem.modul`) still has to be built; guides are versioned with the code.

## D-021 — Staff account lifecycle (2026-11-17)
Status: accepted
Decision: Admins never type passwords for others: creating an account or resetting a password generates a one-time temporary password (shown once) and forces a change at next sign-in. Deactivation uses Shield's ban status (data kept, sign-in refused, reversible); there is no hard delete in the UI. Super Admin and Admin Sekolah accounts and roles can only be managed with `pengguna.kelola-admin` (Super Admin). Admins cannot deactivate themselves or change their own roles. An admin can turn off a user's 2FA when the phone and recovery codes are lost.
Consequences: Without email delivery, temporary passwords are handed over in person.

## D-022 — Two-step verification enforcement (2026-11-17)
Status: accepted (implements D-006)
Decision: `TotpAction` (Shield login action) asks for a code only from users who turned 2FA on. Super Admin chooses roles that must use it (`setting('TwoFactor.requiredRoles')`, permission `sistem.keamanan`); members of those roles are redirected to the setup page until it is on, and cannot turn it off. Five wrong codes cancel the pending sign-in. Recovery codes are shown once after setup or regeneration.
Consequences: Enforcement happens after the first password sign-in (setup cannot be done before signing in).

## D-023 — CSRF and security headers globally (2026-11-17)
Status: accepted
Decision: `csrf` (session token) and `secureheaders` run on every request; `auth-rates` throttles `/masuk` and `/verifikasi`. In the `testing` environment CSRF and throttling are skipped so feature tests can post forms.
Consequences: Every form must include `csrf_field()`.

## D-024 — Admin Sekolah may manage other Admin Sekolah accounts (2026-11-17)
Status: accepted (supersedes the Admin Sekolah part of D-021)
Context: D-021 reserved both Super Admin and Admin Sekolah accounts for Super Admin. The user confirmed that Admin Sekolah should be able to create other admins.
Decision: Only the Super Admin role and Super Admin accounts need `pengguna.kelola-admin` (Super Admin only). Admin Sekolah can create, edit, deactivate and reset other Admin Sekolah accounts and assign the Admin Sekolah role. Nobody can deactivate themselves or change their own roles.
Consequences: A school can run without Super Admin involvement for staff changes; Super Admin stays the only role that can create or manage Super Admins.

## D-025 — Module self-description and the Riwayat core module (2026-11-17)
Status: accepted (extends D-020)
Context: The Fitur page (`sistem.modul`) needs a readable name and description for each module, also while it is switched off. The audit log viewer needed a home.
Decision: Each module may provide `Config/Module.php` returning `label`, `description` and `icon` (Indonesian); a test requires it for every module in `app/Modules`. The audit log viewer is the module `Riwayat` and is core: the audit trail is a security requirement, so its viewer cannot be switched off. Disabling a module only hides routes, menu and guide sections; its data is kept.
Consequences: New modules add `Config/Module.php` and their audit labels in `Riwayat`'s language file. In phase 1 every module is core, so the Fitur page shows an empty optional list until phase 2 modules arrive.

## D-026 — Friendly error pages with a no-dependency fallback (2026-11-17)
Status: accepted
Decision: 404s go through a route override (`App\Controllers\Errors::notFound`); 500s in production use `errors/html/production.php`. Both render `errors/friendly` in the admin layout for signed-in staff and the public layout otherwise, with a fresh view renderer. If rendering fails, open output buffers are discarded and a self-contained page (inline CSS, no settings or database) is returned. Visitors see the school's WhatsApp link on error pages when it is set. No technical details are ever shown outside development.
Consequences: Feature tests receive a 404 response instead of a thrown `PageNotFoundException` (tests assert the status).

## D-027 — Painted storybook illustration style, generated by ChatGPT from the repository (2026-11-17)
Status: accepted (replaces the flat vector style in `ai/style-guide.md`)
Context: The user does not want semi-realistic or 3D-looking images, and wants ChatGPT to work directly from detailed briefs in the repository.
Decision: All illustrations use a hand-painted gouache/watercolour storybook style with stylised characters (not realistic, not 3D), a muted warm palette with one blue accent, and a recurring cast for consistency. Each image has a detailed brief and a ready prompt in `ai/prompts/`; ChatGPT follows `ai/CHATGPT.md` (started with the prompt in `ai/README.md`) and generates the queue one image at a time. Requested sizes follow ChatGPT's shapes (1024², 1536×1024, 1024×1536); Claude crops to the final assets.
Consequences: ChatGPT needs read access to the repository (GitHub connector) or the `ai/` files attached. Images come back to Claude through the chat, since `ai/output/` is git-ignored.

## D-028 — ChatGPT delivers illustrations by pull request into `ai/generated/`; Claude installs (2026-11-17)
Status: accepted (refines D-027)
Context: The user wants ChatGPT to do only the image work and hand it over through the repository, with installation left to Claude. The first delivery (PR #7) put the PNG originals in `ai/generated/`.
Decision: ChatGPT adds the PNG originals to `ai/generated/` (with its README as the delivery table) on a branch `art/illustrations-<date>`, may only set the status of delivered briefs to `generated`, and opens one pull request into `main` without merging it or adding AI attribution. Claude reviews the images, installs the approved ones (WebP under `public/assets/img/`, views) in its own pull request and sets the status to `done`. The originals stay in `ai/generated/` as the source for later re-exports.
Consequences: ChatGPT needs write access to the repository acting as the `arumiforge` account, or the commit-policy check fails; without it the user uploads the files on GitHub. The originals (about 27 MB for 001–012) are part of the repository history.

## D-029 — Parallel sessions with an integration branch per phase (2026-11-17)
Status: accepted
Context: Phase 2 has four fairly independent parts; the user asked for one coordinator session and parallel worker sessions.
Decision: Process in `docs/coordination.md`: integration branch `phase-2` from `main`; the coordinator lands a shared foundation (migrations, models, permissions, settings, menus, extension points, plan) before workers start; each worker owns a disjoint file set (`docs/phase-2-plan.md`) and opens a PR into `phase-2`; only the coordinator edits shared docs and merges into `phase-2`; the user merges `phase-2` into `main`.
Consequences: Workers ask the coordinator for changes to shared files instead of making them; one `composer.lock` writer.

## D-030 — Card PDF with FPDF; PhpSpreadsheet for XLSX (2026-11-17)
Status: proposed (replaces the PDF part of D-007)
Context: Dompdf (D-007) is LGPL-2.1, outside the MIT/BSD/Apache/ISC rule that needs no extra approval. The card is a small fixed layout.
Decision: `setasign/fpdf` (MIT) draws the registration card; the QR is a PNG from `chillerlan/php-qrcode`. `phpoffice/phpspreadsheet` (MIT) reads XLSX/CSV imports. Revisit Dompdf (or another library) for HTML-based report PDFs in phase 4 with the user's approval.
Consequences: Card text uses FPDF core fonts (Latin-1): text is converted from UTF-8; characters outside Latin-1 are transliterated.

## D-031 — Registration numbers (2026-11-17)
Status: proposed (FR-REG-03; the school confirms the format and yearly reset)
Decision: Format from `setting('Pendaftaran.numberFormat')` (default `PMB-{YEAR}-{0000}`; tokens `{YEAR}`, `{YY}`, `{0000}` = zero-padded sequence). One counter row per scope in `registration_counters` (scope = academic year by default, `numberScope = never` for one endless sequence), incremented inside the registration transaction with `SELECT … FOR UPDATE`. The number is assigned when the form is submitted, shared by online and offline, unique, immutable and never reused (deleted applicants keep their number).
Consequences: Gaps appear when an applicant is deleted; that is intended.

## D-032 — Duplicate warnings without leaking data (2026-11-17)
Status: proposed (FR-REG-05)
Decision: `DuplicateChecker` matches NIK, NISN, and normalised name + birth date. On the public form a match never blocks registration and never shows the other record: the applicant gets a neutral hint to use "Cek Status" if they registered before, and the new record is flagged `possible_duplicate` for the committee. Staff entering an offline registration see the matching records and must confirm before saving. Committee review is audited (`duplicate_reviewed`).
Consequences: Real duplicates are cleaned up by staff, not prevented online.

## D-033 — Module extension points (2026-11-17)
Status: accepted (extends D-020, D-025)
Decision: A module's `Config/Module.php` may list `requires` (a module is off while a required module is off). Modules may provide `Config/PublicMenu.php` (public navigation), `Config/Audit.php` (Riwayat labels: events, subjects, settingGroups, fields, eventColors, boolFields), `Views/panels/<slot>.php` rendered by `module_panels('<slot>', $data)` on another module's page (slots `applicant_admin`, `applicant_public`), and idempotent `Database/Seeds/InstallSeeder` / `DemoSeeder` run by `spmb:install` (`--demo`).
Consequences: Pages compose sections from modules without hard dependencies; Riwayat's language file stays small.

## D-034 — Applicant access without an account (2026-11-17)
Status: proposed (implements D-008)
Decision: After a successful status check (registration number + date of birth, throttled per IP, one generic error message) or opening the private link `/tautan/<token>`, the visitor's session holds a grant for that applicant (`service('applicantAccess')`), sliding, `Pendaftaran.applicantSessionMinutes` (30) of inactivity. The private-link token is shown once after registration and stored only as a SHA-256 hash. Card QR tokens are stored as issued (needed to reprint the same QR) and are revocable; they open only a minimal check page.
Consequences: A lost private link cannot be shown again; the number + birth date check still works.

## D-035 — Card available immediately by default (2026-11-17)
Status: proposed (FR-CARD-04; committee decision pending)
Decision: `setting('Kartu.availableWhen')` = `immediately` (default) or `verified` (after the committee sets the applicant to "Sudah diperiksa"). Staff with `kartu.cetak` can always print.

## D-036 — Uploaded documents (2026-11-17)
Status: proposed (FR-DOC-01…04)
Decision: Files live in `writable/uploads/berkas/<yyyy>/<random>.<ext>` and are served only by controllers that check `pendaftar.view` or the applicant grant. Extension, real MIME type and size are checked per document type. Images are resized to at most `Berkas.imageMaxEdge` (1600 px) on the longest side and saved as JPEG at `Berkas.imageQuality` (80) without EXIF; PDFs are kept as uploaded within the size limit. Replacing a file keeps the old row soft-deleted. Applicant document status: incomplete / pending / to_follow / complete, recomputed after each change.

## D-037 — Applicant form fields are settings (2026-11-17)
Status: proposed (school's field list pending)
Decision: The `applicants` table holds the superset of likely fields; `Pendaftaran.requiredFields` and `Pendaftaran.hiddenFields` decide what the form asks. Defaults: name, gender, birth place and date, address, parent/guardian name and WhatsApp number, previous school required; NISN required; NIK optional; KK number and parent occupations hidden; no income field (UU PDP: minimum data). NIK is stored in plain text for exact duplicate checks, masked in lists and visible only with `pendaftar.view`.

## D-038 — Table names (2026-11-17)
Status: accepted
Decision: New tables use English names (`waves`, `applicants`, `registration_counters`, `document_types`, `applicant_documents`, `card_tokens`), like the phase 1 tables; the school list keeps the name `ref_sekolah` from D-012. Status codes are stored in English and labelled in Indonesian (`app/Language/id/Status.php`).

## D-039 — Previous-school import rules (2026-11-18)
Status: proposed
Decision: Imports upsert by NPSN, otherwise by name + district + regency; they never delete, never change `is_active`, and empty cells never wipe data. Bulk writes skip per-row audit and log one `schools_imported` event. MI come from EMIS files (`spark referensi:import --file=`), not Dapodik.

## D-040 — Dapodik access needs a decision (2026-11-18)
Status: superseded by D-057 (no key used; national JSON list instead)
Context: The Dapodik portal is now a single-page app; its API (`/api/progress-pengiriman/...`) requires an `Authorization: Bearer` key that the portal publishes in its own `/env.js`. The importer was built against the endpoints and field names read from the portal's public bundle, but was not run against live data.
Decision: The importer sends a key only when the operator sets `referensi.dapodikToken` in `.env`; until the owner decides whether using that key is acceptable, previous schools are loaded with the CSV/XLSX import.

## D-041 — Registration card layout (2026-11-18)
Status: proposed
Decision: The card is printed on the top half of an A4 sheet with a cut line (A5 landscape area), black on white, with a box for a glued 3×4 photo. The QR is drawn as vector shapes from the QR matrix (sharper print, no temporary files).

## D-042 — Semantic audit events for cards and documents (2026-11-18)
Status: accepted (extends D-015)
Decision: Card and document writes run with model callbacks off and log one meaningful event each instead of generic created/updated rows: `card_issued`, `card_revoked`, `card_printed` (subject: the applicant) and `document_uploaded`, `document_replaced`, `document_to_follow`, `document_verified` (with old/new values). Card scan times (`last_seen_at`) are not audited.

## D-043 — Document upload rules (2026-11-18)
Status: proposed (refines D-036)
Decision: Images are accepted up to `Berkas.imageUploadLimitKb` (10 MB, phone cameras) and the type's `max_size_kb` applies to the resized JPEG; for PDFs it applies to the uploaded file. Images are processed with GD directly (EXIF orientation applied, white background, JPEG re-encode removes metadata). Applicants cannot replace a document already marked valid or change a cancelled registration; staff can. "Menyusul" only for `may_follow` types without a usable document. A document type can be deleted only if never used; otherwise it is hidden.
Consequences: Server limits must allow 10 MB uploads (`docs/deployment.md`).

## D-044 — Online registration closes when the wave quota is full (2026-11-18)
Status: proposed
Decision: The public form closes when no wave covers today, when `Pendaftaran.onlineOpen` is off, or when the current wave's quota is reached. Staff can still register offline above the quota.

## D-045 — Duplicate check scope (2026-11-18)
Status: proposed (refines D-032)
Decision: Duplicate checks run within the same academic year. Offline duplicates confirmed by staff are still flagged `possible_duplicate` for committee review.

## D-046 — Staff can issue a new private link (2026-11-18)
Status: proposed (refines D-034)
Decision: `POST /admin/pendaftar/<id>/tautan` (`pendaftar.edit`, audited `private_link_created`) replaces the applicant's private link; the old link stops working and the new one is shown once with a WhatsApp share button. Always-required form fields: name, gender, birth place and date, address, parent WhatsApp number, previous school, and at least one of father/mother/guardian name. NIK and KK are masked on the applicant's own page.

## D-047 — Quota behaviour per wave (2026-11-18)
Status: accepted (answered by the user; replaces D-044)
Decision: Each wave has `quota_mode`: `none` (the quota is information only), `close` (online registration closes when the wave's applicants reach the quota) or `online_limit` (online registration closes when online applicants reach `online_quota`, e.g. quota 200, online limit 150). Staff can always register offline. Cancelled and deleted applicants do not count.

## D-048 — KK number, parent occupation and income (2026-11-18)
Status: accepted (answered by the user; replaces the KK/occupation/income part of D-037)
Context: The ethics committee and the education office approved collecting the KK number, parent occupation and income; parents and the school agreed.
Decision: KK number, father/mother/guardian occupation and father/mother/guardian monthly income are optional fields by default. Occupation and income are dropdowns whose lists are settings (`Pendaftaran.occupationOptions`, `incomeOptions`; Dapodik categories by default, editable by Admin Sekolah); the chosen text is stored. Each configurable field can be Wajib, Tidak wajib, Hanya diisi petugas (`staffOnlyFields`: not on the public form, filled by staff) or Tidak ditampilkan.
Consequences: Retention and access rules of UU PDP apply to these fields as to the rest of the applicant data (visible only with `pendaftar.view`, audited).

## D-049 — Random code at the end of registration numbers (2026-11-18)
Status: accepted (answered by the user; extends D-031)
Decision: The number format may contain one `{ACAK}` (4 characters) or `{ACAK:n}` token (n = 1…5), normally at the end, e.g. `PMB-{YEAR}-{0000}-{ACAK:3}` → PMB-2027-0001-K7Q. Characters: uppercase letters and digits without look-alikes (no O, I, L, 0, 1), from `random_int`. Without the token there is no random part. Numbers still restart every academic year (D-031 confirmed) and are never reused.

## D-050 — One installation per school (2026-11-18)
Status: accepted (confirms D-004; interview round 1, Q1)
Decision: Each school gets its own installation and database. First client: SMP NU Al Ma'ruf Kudus at `spmbsmpnualmarufkudusweb.id`. The school's name, logo and colours are entered in Pengaturan → Identitas Sekolah (white label); nothing school-specific goes into code.

## D-051 — Roles in use (2026-11-18)
Status: accepted (interview round 1, Q4; refines D-014); unused optional roles removed by D-063
Decision: The school uses Admin Sekolah (everything for the school, including settings for waves, documents, cards, tests and uniforms), Panitia Pendaftaran (registration work only: applicants, documents, cards, test attendance, re-registration and uniform pickup; no settings) and the applicant access used by parents. Panitia gains `tes.kehadiran`, `daftar-ulang.proses` and `seragam.proses`. Kepala Sekolah, Petugas Tes, Petugas Daftar Ulang and Petugas Seragam stay available but unused by default, so tasks can be handed out later without a code change.

## D-052 — "Akun siswa" without a password; messages instead of live chat (2026-11-18)
Status: accepted (confirms D-008 and D-034; interview round 1, Q3 and Q6)
Decision: The student account used by parents is the existing no-password access (registration number + birth date, or the private link). Chat is not live: from that page parents send messages, criticism and suggestions; the committee (`chat.balas`) reads them in an inbox and replies; replies show on the applicant's page (and later via WhatsApp, phase "Later"). No WebSocket or polling server needed. Built in phase 5 (module Chat, renamed in the UI to "Pesan").

## D-053 — Compact visitor analytics (2026-11-18)
Status: accepted (refines D-009; interview round 1, Q5)
Decision: Built-in, no third-party script, deliberately simple: page views and unique visitors per day, top pages, and simple totals for referrers and device type. No per-visitor detail.

## D-054 — Brand images and school branding packs (2026-11-18)
Status: accepted (extends D-019, FR-PLT-01)
Context: The first client delivered a square logo, a landscape logo for light and dark backgrounds, and the logo of its parent organisation (LP Ma'arif NU), and asked for a favicon and a link-preview image.
Decision: Brand images are settings, never code: square logo, landscape logo (light) and its dark-mode version, app icon (512 px), link-preview image (1200 × 630), favicon, and the parent organisation's name and logo for the website footer ("Di bawah naungan"). They are uploaded in Pengaturan → Identitas Sekolah or loaded from a branding pack with `php spark spmb:branding clients/<school>/branding` (branding.json + images); `App\Libraries\BrandingAssets` stores them in `writable/uploads/branding/` and `/aset/<slug>` serves them. Pages carry Open Graph / Twitter tags, `theme-color` and `apple-touch-icon`. Each client's originals and pack live in `clients/<school>/` (data, not code).
Consequences: The public and sign-in headers show the landscape logo (swapping to the dark version in dark mode) when set; otherwise logo + name as before. In dark mode the accent text tints are lighter so dark brand colours stay readable.

## D-055 — Optional illustration accent set (2026-11-18)
Status: accepted (refines D-027)
Decision: `School.illustrationAccent` ('' = blue default, 'hijau' = green) makes `illustration()` use `<name>-hijau.webp` (and `<name>-dark-hijau.webp`) when present and fall back to the default painting otherwise. ChatGPT makes the green set by editing the originals (brief 013); brief 014 adds the missing dark versions. SMP NU Al Ma'ruf Kudus uses the green set (#005c2f brand, logo green and NU green).

## D-056 — Go-live for the school's review (2026-11-18)
Status: accepted (interview round 1, Q2 and Q8)
Decision: Go live as soon as possible on `spmbsmpnualmarufkudusweb.id` so the school can check it; the school enters wave 1 dates itself. Cloudflare (DNS, tunnel, Access) runs on the developer's (Arumi Studios') account. `deploy/provision.sh` prepares a fresh Ubuntu 24.04 server; the checklist is in `docs/deployment.md` ("Go-live").
Consequences: Arumi Studios provides the VPS and keeps the Cloudflare account; transfer to the school later is a DNS/account change, not a code change.

## D-057 — National SD/MI list from a JSON file (2026-11-18)
Status: accepted (resolves D-040)
Context: Arumi Studios prepares one JSON file with every SD and MI in Indonesia (NPSN, name, village, district, regency, province).
Decision: `php spark referensi:import --file <list>.json` (also `.json.gz`, NDJSON) loads it with the same upsert rules as D-039; keys are matched by alias, and the level is taken from the school name when the file has none. This is the main source of previous schools; the Dapodik importer stays optional and no portal access key is used. The search still lists the configured provinces (`Referensi.provinces`, Jawa Tengah) first.
Consequences: Schools from all provinces can be chosen, so fewer "sekolah lain" entries need mapping. The file is kept out of git and imported on the server.

## D-058 — The national SD/MI list ships with SPMB (2026-11-18)
Status: accepted (user's request; refines D-057)
Context: Arumi Studios delivered the list as 38 JSON files, one per province (177,422 SD and MI: NPSN, name, level, status, village, district, regency, province). It is public data with no personal data, so it may live in the repository.
Decision: The list is default data: gzipped per-province files plus a manifest in `app/Modules/Referensi/Database/Data/sekolah-sd-mi/` (2.7 MB). `spmb:install` loads it and every deploy runs `referensi:import --bawaan`, which is skipped while the manifest version equals `Referensi.bundledVersion`. Rows get source `nasional`; D-039 upsert rules apply. Temporary `NP…` numbers are not treated as NPSNs.
Consequences: Every installation can find any SD/MI in Indonesia without a manual import; the Jawa Tengah-first ordering of the search stays. Updating the list = replace the files, bump the manifest version, deploy. Replaces "keep the file out of git" in D-057.

## D-059 — Placement test model: rooms, calendar, sessions (2026-11-18)
Status: accepted (phase 3 foundation; the school sets days, rooms and quotas itself, interview round 1)
Decision: Module `Tes`. A session is one room on one date and time with a quota (default: the room's capacity) and an optional wave (`null` = applicants of every wave, so the school can test per wave or after all waves). Holidays are dates without tests: sessions cannot be created on them and the allocation skips them. Each applicant has at most one current seat (`test_assignments`, status pending/present/absent/rescheduled); every change is also a row in the insert-only `test_schedule_changes` log (FR-TEST-04). A cancelled or deleted applicant frees the seat without deleting the row.

## D-060 — Automatic allocation (2026-11-18)
Status: accepted (FR-TEST-02, brief §4)
Decision: Staff with `tes.atur` preview and then run the allocation for one wave or all waves from a start date (default tomorrow). Eligible: applicants of the academic year whose status is in `Tes.eligibleStatuses` (registered, verified), not deleted, without a seat, and with complete documents only when `Tes.requireCompleteDocuments` is on. They are placed in registration order (`applicants.id` within the year, the same order as the numbers; online and offline equal) into active sessions in time order (date, start time, room order) up to the free seats. Running it again only places applicants without a seat; nobody is moved. Applicants left without a seat are reported so the school can add sessions.

## D-061 — Attendance by QR or search (2026-11-18)
Status: accepted (FR-TEST-03, D-051)
Decision: Panitia Pendaftaran and Petugas Tes (`tes.kehadiran`) record attendance on the session roster: Hadir / Tidak hadir per row, a camera scanner in the page (`qr-scanner`, MIT; BarcodeDetector where available), a text field for USB scanners and typed numbers, and a "Catat Hadir" button on the card check page `/kartu/<token>` for signed-in staff. Someone who comes to another session is moved there with the reason "Hadir di sesi lain" (logged) and then marked present. After a session, the remaining participants can be marked absent in one step. A mark can be undone (back to "Belum tes"); every mark is audited.

## D-062 — Schedule shown to applicants (2026-11-18)
Status: accepted (brief §3: the latest card shows the schedule once set)
Decision: When `Tes.scheduleVisible` is on (default), the applicant's page shows day, time, room, location, status and the instructions text (`Tes.instructions`), and the PDF card's "Jadwal Tes" line shows the session; otherwise both say "Belum dijadwalkan" / that the schedule will be announced. The card is never regenerated as new data: it reads the current schedule each time it is printed.

## D-063 — Only three roles: Admin Sekolah, Panitia, Siswa (2026-11-18)
Status: accepted (user's instruction; replaces the "optional roles" part of D-014 and D-051)
Decision: The school uses exactly three roles: Admin Sekolah (`admin`), Panitia (`panitia`, one role for all committee work: registration, documents, cards, test attendance and seat moves, re-registration, uniform pickup, replies to parents) and Siswa (the no-password applicant access, D-052; not a staff account). Super Admin stays as the developer's technical account. The groups Kepala Sekolah, Petugas Tes, Petugas Daftar Ulang and Petugas Seragam are removed; migration `MergeStaffRolesIntoPanitia` moves any account in them to Panitia and drops them from the two-step verification policy. Guides: `/panduan/panitia` (old role guide URLs redirect). Permissions stay fine-grained, so a role could be split again later without code changes in modules.
Consequences: Reports (`laporan.*`) are for Admin Sekolah only. Tests that need a read-only staff account use per-user permissions (`Tests\Support\ViewerAccounts`).

## D-064 — Placement test details settled while building (2026-11-18)
Status: accepted (phase 3 packages A–C, reviewed by the coordinator; details of D-059…D-061)
Decision:
- Sessions and rooms: a session can be deleted only when it has no assignment row at all (cancelled applicants included); otherwise it is deactivated. A room can be deleted only when no session uses it. Overlap checks in a room count inactive sessions too. Changing the date, time or room of a session with participants asks for confirmation; participants keep their seat. The session generator skips holidays and existing overlaps and logs one `sessions_generated` event.
- Seats: "past" means a test date before today, so today's sessions stay usable for walk-ins. A move to an earlier date needs `tes.atur`. A full session is accepted only after staff confirm ("Tetap masukkan walau sesi penuh"); `Scheduler::assign()` and `move()` take `$allowOverQuota`. Removing someone already marked present is refused (undo the attendance first). Seat events are audited on the applicant (`test_assigned`, `test_moved`, `test_removed`); an allocation run logs one `test_allocated` on `test_sessions`.
- Attendance: undo always returns to "Belum tes"; recording the same status again changes and logs nothing; "mark the rest absent" is possible only after the session's end time; attendance is not limited to today, so mistakes of earlier days can be corrected. A revoked card is refused with a clear message.
Consequences: Admin Sekolah prepares sessions and runs the allocation; Panitia records attendance and moves walk-ins on test day.

## D-065 — Correct domain; provisioning guards for custom SSH ports and password logins (2026-11-19)
Status: accepted (user's answer while preparing the first VPS; corrects the domain in D-050 and D-056)
Context: The first client's domain is `spmbsmpnualmarufkudus.web.id`; the repository had `spmbsmpnualmarufkudusweb.id` (typo). The VPS bought for it runs sshd on a provider-set custom port and is reached as root with a password from Bitvise on Windows. `provision.sh` enabled a deny-all firewall before the tunnel existed (new SSH logins blocked) and turned password login off in the main `sshd_config` (no effect on cloud images, a lock-out on servers without a key).
Decision: The domain is `spmbsmpnualmarufkudus.web.id` everywhere (docs, client README, `branding.json`, share image). `provision.sh` keeps the port(s) sshd listens on open in ufw while `cloudflared` is not running (removed by hand after SSH through the tunnel works; `KEEP_SSH_OPEN=0` skips it) and switches password login off through `/etc/ssh/sshd_config.d/00-spmb.conf` only when root or a sudo user has an SSH key. Tunnel ingress uses `127.0.0.1` and the real SSH port; `SSH_KNOWN_HOSTS` is built from the server's host key, not `ssh-keyscan`; `spark` runs as `deploy`. Server IPs and ports stay out of the repository.
Consequences: Running the script over a password-only root session no longer locks the admin out; password login stays on (with a warning) until a key is added and the script runs again. Clients without a proxy command reach SSH with `cloudflared access tcp` (docs/deployment.md).

## D-066 — Docker on the VPS, admin access that does not depend on SSH or Docker (2026-11-22)
Status: accepted (user, 2026-11-22; replaces the bare-metal server layout of D-011/D-056 and `deploy/provision.sh`)
Context: The production VPS (`spmb-prod`, Ubuntu 24.04.5) is a NAT VPS: private address, sshd on a provider-set port, root with a password from Bitvise, and no provider console. More apps will share the server later, and moving to another server must be easy. The user asked about Proxmox; Proxmox replaces the OS and network and needs nested virtualisation, so installing it here without a console risks a permanent lock-out.
Decision: No Proxmox. Every app runs as its own Docker Compose stack (own network, database and volumes) that publishes one port on `127.0.0.1` only, taken from a port list on the server; nothing listens publicly. `cloudflared` (tunnel) and Cockpit (browser console: terminal, services, logs, reboot) run on the host, not in Docker, so admin access survives a broken Docker or a broken sshd. Cockpit and SSH are reachable only through Cloudflare Tunnel behind Cloudflare Access. A one-time `setup.sh` prepares a fresh Ubuntu 24.04 server (Docker, cloudflared, Cockpit, firewall with the D-065 lock-out guards, swap, security updates, log limits, `live-restore`); it is idempotent and never turns off the access the admin is using.
Consequences: A new or replacement server needs only `setup.sh`, the git checkout and a restore of each stack's backup. Docker publishes no public ports, so ufw and Docker do not fight.

## D-067 — Staging and production as two stacks on one VPS, from the one `main` branch (2026-11-22)
Status: accepted (user, 2026-11-22)
Decision: The same VPS runs `spmb-staging` (`staging.<domain>`, own database and files) and `spmb-production`. There is one long-lived branch, `main`. Staging is deployed from `origin/main` (or a given commit); production is promoted to the exact image that is running on staging (or a given commit/tag), so production never runs an untested build. Development stays on Windows with Laragon (Nginx, MySQL) from the same repository.
Consequences: Staging data is test data only; never copy production personal data to staging (UU PDP).

## D-068 — The server pulls and builds; no deploy key in the repository or in GitHub (2026-11-22)
Status: accepted (user, 2026-11-22; replaces the GitHub Actions SSH deploy of D-011)
Decision: The developer gives the server read access to the repository themselves (their own key or token, kept on the server, never in the repository or in GitHub secrets). A server command (`spmb deploy staging|production [ref]`) fetches, builds the image from the exact commit (multi-stage: Node 24 for assets, PHP 8.5 FPM, Nginx), backs up the database, starts the new containers, runs migrations and the bundled data import, and can roll back to the previous image. The `Deploy` workflow in GitHub Actions is retired; CI keeps linting and testing.

## D-069 — Minimum runtime versions: PHP 8.5.13, Node.js 24, MySQL 8.4 (2026-11-22)
Status: accepted (user, 2026-11-22; updates D-001)
Decision: `composer.json` requires `php ^8.5.13`; `package.json` requires Node `>=24`; CI runs PHP 8.5 with MySQL 8.4 and Node 24; the Docker image uses `php:8.5-fpm` and `node:24`. The full suite (424 tests) passed on PHP 8.5.13 with MySQL 8.4 before the switch. Laragon on Windows needs PHP 8.5.13+ and Node 24 added.

## D-070 — Visual rules: Lucide icons without backgrounds, no eyebrows, no accent bars or accent borders (2026-11-22)
Status: accepted (user, 2026-11-22; updates D-010)
Decision: Icons come from Lucide (`lucide-static`, ISC) through the `icon()` helper; only the paths of the icons in use are copied into the helper, so production needs no Node. Icons sit directly next to text in `currentColor`, with no tinted square or circle behind them. No eyebrow labels (small uppercase or tracked text above a heading), no short decorative lines under or above headings, no cards with a coloured top or side border. Heavier pages are accepted: illustrations, animation and rich visuals are welcome as long as every feature works on mobile and desktop and `prefers-reduced-motion` is respected. Charts must never overlap text at 360 px (labels shortened or rotated, data labels off on small screens, legend below). Rules live in `spmb-ui`.

## D-071 — Writing standard: `bahasa-indonesia-plain` (2026-11-22)
Status: accepted (user, 2026-11-22; extends `spmb-copy`)
Decision: The user's `bahasa-indonesia-plain` skill (plain language, EYD, inclusive and trauma-informed writing, number literacy, RASA check) is the writing standard for all Indonesian text. `spmb-copy` keeps SPMB's glossary, the "Anda" form of address and guide structure. New and rewritten text uses sentence case for headings, buttons and labels; existing Title Case labels are changed in a later copy sweep, not piecemeal.

## D-072 — Public Tanya Jawab page (2026-11-22)
Status: accepted (user, 2026-11-22)
Context: The writing skill says "Jangan gunakan FAQ"; the user explicitly asked for a Q&A page for parents.
Decision: The public site gets `/tanya-jawab`: questions grouped by topic, edited by Admin Sekolah in the dashboard (white label, nothing school-specific in code). Starter questions for SMP NU Al Ma'ruf Kudus ship in the client pack (`clients/smp-nu-al-maruf-kudus/`) and are loaded with the branding pack. Answers point to the real pages (jadwal, persyaratan, cek status) instead of repeating them, so the page does not replace clear content elsewhere.

## D-073 — Codex makes the visual assets; identity is santri, Islamic, Nahdlatul Ulama, Indonesian and Bhinneka (2026-11-22)
Status: accepted (user, 2026-11-22; replaces ChatGPT in D-027/D-028)
Decision: Codex (with repository access) makes all illustrations, special buttons, art, patterns and other visuals from briefs Claude writes in `ai/`; Claude installs and wires them in. The visual identity for this product is santri, Islamic, Nahdlatul Ulama, Indonesian and Bhinneka Tunggal Ika: warm, respectful, inclusive of every region, without stereotypes. School-specific marks (logos, names) stay in settings and the client pack; generic assets must work for any school.

## D-074 — Cloud environment setup lives in the repository (2026-11-22)
Status: accepted (user, 2026-11-22)
Context: Several Claude accounts work on SPMB and share nothing but the repository. The old inline setup script in one account's environment broke when PHP 8.5.13 became the minimum (D-069), and other accounts had no record of it.
Decision: `.claude/cloud/setup.sh` is the single setup script for Claude Code cloud environments (PHP 8.5.13+ from the ondrej PPA, Node.js 24 from NodeSource, MySQL, dependencies, build, demo install). Each account's environment runs it through a one-line bootstrap; `docs/cloud-environment.md` lists the settings (name, repository, network, variables `COMPOSER_ALLOW_SUPERUSER=1` and `TZ=Asia/Jakarta`, no secrets).
Consequences: Runtime changes are made once in the repository and reach every account at its next fresh session.

## D-075 — How Codex delivers visual assets (2026-11-22)
Status: accepted (coordinator, platform package D; details of D-073)
Decision: Codex delivers ready-to-install files under `ai/generated/install/` (mirroring `public/assets/img/` and `resources/css/visual/`) plus untrimmed WebP masters in `ai/generated/`, one pull request per batch into `main`, never merged by Codex. Patterns and dividers are `#000` SVG masks painted with `var(--color-primary-*)`, so the brand colour stays in settings; buttons and loaders use `currentColor` and custom properties. Paintings keep the swappable blue accent (D-027) and every new one also gets `-dark`, `-hijau` and `-dark-hijau` variants. `ai/tools/check_assets.py` checks names, sizes, budgets, alpha and SVG/CSS safety before Claude installs. A root `AGENTS.md` points Codex to `ai/CODEX.md`.
Consequences: Installing needs a `resources/css/visual/` folder imported from `app.css`, a loader partial, `.tombol-daftar` on the main call to action, a fallback share image, and (later) `--tombol-teks` from the brand colour's luminance for schools with a light brand colour.

## D-076 — Staging runs as production (2026-11-22)
Status: accepted (coordinator, platform package A)
Decision: The staging stack runs with `CI_ENVIRONMENT = production`, so it behaves exactly like production (errors, caching, security headers). As a result `spmb:install --demo` is refused on staging; test accounts are created in the admin screens. Staging holds test data only, never a copy of production personal data (D-067).
Consequences: If demo accounts are wanted on staging later, `spmb:install` needs an explicit opt-in (for example `--demo --allow-staging`).

## D-077 — Direct SSH stays open, key-only (2026-11-23)
Status: accepted (user, 2026-11-23; amends D-066 "nothing listens publicly")
Context: The VPS has no provider console. If the direct SSH port were closed, Cockpit and SSH would both depend on the Cloudflare tunnel, and a tunnel outage (Cloudflare problem, revoked token, broken cloudflared update) would lock everyone out.
Decision: The port(s) sshd listens on stay open in the firewall for good, with password login off once a key login is proven (`setup.sh` switches it off through `/etc/ssh/sshd_config.d/00-spmb.conf`). Day-to-day access still goes through the tunnel (SSH behind Cloudflare Access, Cockpit); direct SSH with a key is the last way in. No fail2ban: on the NAT VPS every client appears to come from the provider's gateway address, so a ban would lock everyone out; key-only login already defeats password guessing.
Consequences: The private key (with a passphrase) must be kept safe in the password manager. Everything else still listens on `127.0.0.1` only.

## D-078 — Light theme by default (2026-11-23)
Status: accepted (user, 2026-11-23)
Context: Pages followed the device theme (`prefers-color-scheme`) until a visitor used the theme toggle, so phones and laptops set to dark showed the school's site dark on first visit.
Decision: Every page starts light, whatever the device theme. Dark mode applies only after someone picks it with the theme toggle (remembered per browser as `spmb-theme`). The plain error page is light only.
Consequences: Dark variants of illustrations, logos and charts stay in use for people who choose dark mode.

## D-079 — Off-site backups to Cloudflare R2 with restic (2026-11-23)
Status: accepted (user, 2026-11-23)
Context: Daily backups stayed on the VPS itself, so losing the server (failure, break-in, provider) would lose the data and its backups together. The production backups hold personal data (UU PDP).
Decision: `spmb offsite setup` connects a private Cloudflare R2 bucket (S3 API, token limited to that bucket, Object Read & Write). Every daily and manual `spmb backup <env>` then uploads the archive with restic, encrypted on the server with a random password that is shown once and kept in the password manager; snapshots are tagged by environment and kept 14 daily, 8 weekly, 12 monthly. The backup before a deploy stays local. Bucket URL, keys and password live only in `/opt/apps/spmb/offsite.env` (root, 0600) and the password manager, never in the repository.
Consequences: A failed upload fails the backup unit while the local archive stays. Restoring on a new server needs the saved `offsite.env` values, then `spmb offsite get` and `spmb restore`. Whoever controls the server can also delete off-site snapshots; R2 bucket lock rules can be added later if that risk matters.

## D-080 — Staff sign in with email or username (2026-11-23)
Status: accepted (user, 2026-11-23)
Decision: The sign-in page has one field "Email atau nama pengguna" plus the password. A value with `@` is checked as an email, anything else as the username (Shield `validFields` = email, username). Applicants still have no account (D-008, D-063).

## D-081 — Mobile navigation: bottom bar, right-hand drawer, small top bar (2026-11-23)
Status: accepted (user, 2026-11-23)
Decision: Below `md` every page has a fixed bottom bar with five items.
- Public site: Beranda · Persyaratan · **Daftar** · Jadwal · Cek Status. Daftar sits in the middle as a larger round button raised above the bar, with no text under it (name for screen readers only; user, 2026-11-23). Items whose module is off are replaced by Panduan / Tanya Jawab so the bar keeps its shape.
- Dashboard: Dasbor · Data Pendaftar · **Cari pendaftar** (raised, opens the search) · Periksa Berkas · Menu (opens the sidebar). Items are filtered by permission; empty slots fall back to other allowed menu items.
The top hamburger menu opens as a drawer that slides in from the right (not a drop-down). The public site gets a small bar above the header with the school's social media links and the staff sign-in link (moved out of the footer). Social links are settings (`School.social*`), hidden when empty.

## D-082 — Home page art and three.js (2026-11-23)
Status: accepted (user, 2026-11-23; extends D-073)
Decision: Every card on the home page, each "Cara mendaftar" step and every button with a unique function on the home page gets its own Codex art instead of a generic icon or a plain CSS box (briefs 036+). Each empty state with a different condition gets its own painting. Codex art used as icons is shown with a small three.js scene (`resources/js/ikon3d.js`, MIT): it floats and tilts towards the pointer or finger; loaded only on pages that use it, after the page is idle; the plain image stays when WebGL is missing, the device is slow, or `prefers-reduced-motion` is on.

## D-083 — Images are shown as they are in dark mode (2026-11-23)
Status: accepted (user, 2026-11-23; amends the dark variant rule of D-075)
Decision: No plate, card or background colour is added behind an illustration in dark mode (no `bg-white` box around the hero, no tinted frame). Images are shown as delivered. New Codex art is delivered on real transparency that reads on both the light and the dark page, so new briefs no longer ask for `-dark` copies; existing `-dark` files keep working through `illustration()`.

## D-084 — Hero slideshow, replaceable by the school (2026-11-23)
Status: accepted (user, 2026-11-23)
Decision: The image on the right of the home hero is an automatic slideshow (crossfade, about 6 s, no dots, pauses on hover/focus and when the tab is hidden, no motion under reduced motion). Its default slides are Codex paintings; Admin Sekolah can upload up to 6 own pictures in Identitas Sekolah → Tampilan, which replace the defaults. The edges of every slide fade softly into the page (CSS mask), so no picture shows a straight cut against the text on the left.

## D-085 — School contact block with a Google Maps embed (2026-11-23)
Status: accepted (user, 2026-11-23)
Decision: Identitas Sekolah gets a "Peta lokasi" field. Admin Sekolah pastes the Google Maps embed code or link; only an `https://www.google.com/maps/embed?…` URL is stored and shown in an `<iframe>` (lazy, `referrerpolicy="strict-origin-when-cross-origin"`). The home page shows a "Lokasi dan kontak" section with the map, address, phone (tap to call), WhatsApp and email; the footer repeats phone and email.

## D-086 — Public assets are minified, originals kept (2026-11-23)
Status: accepted (user, 2026-11-23)
Decision: `npm run build` writes every public asset minified: CSS and JS (already), and SVG files through svgo into `public/assets/img/`, from originals kept unminified in `resources/img/` (the source of truth for SVG). Raster images are already compressed WebP from Codex; their masters stay in `ai/generated/`.

## D-087 — Developer credit and the first client's slogan (2026-11-23)
Status: accepted (user, 2026-11-23)
Decision: Both the public and the dashboard footer end with the plain text "Developed by : Mr. F" (no link). SMP NU Al Ma'ruf Kudus's slogan (new setting `School.motto` "Slogan sekolah", shown under the school name on the home page and in the footer; set in the client pack) is "Beriman, Cerdas, Terampil, Mandiri, Berakhlaqul Karimah dan Berwawasan Lingkungan" (standard spelling "Terampil" chosen by the user).

## D-088 — Long text folds, contents highlight, friendlier dates (2026-11-23)
Status: accepted (user, 2026-11-23)
Decision: Long blocks (table of contents, long guide sections, long answers) are folded with "Lihat selengkapnya" / "Tutup" (keyboard and screen-reader friendly, open when JavaScript is off). The table of contents on guide pages highlights the section in view. Date fields use the app's own Indonesian date picker (day names and months in Indonesian, quick month and year choice for birth dates, typing still allowed), progressively enhancing `input[type=date]`.

## D-089 — No disability or assistive devices in illustrations (2026-11-24)
Status: accepted (user, 2026-11-24; narrows the Bhinneka row of D-073)
Decision: Illustrations do not show disability or assistive devices: no wheelchairs, hearing aids, walking canes, crutches, white canes, prosthetics, sign-language poses or ramps as a subject. Diversity is shown through regions, skin tones, ages, builds, kerudung styles and everyday clothing; glasses are fine. The cast in `ai/style-guide.md` was changed accordingly (Pak Rahmat is a Minang father, Fajar has no hearing aid, Mak Ijah has no cane) and briefs 019, 020, 027 and 051 were edited before Codex made them; none of the installed paintings shows such a device.

## D-090 — "Cara mendaftar" gets its own art (2026-11-24)
Status: accepted (user, 2026-11-24; changes briefs 046–048 from D-082)
Context: The user asked for special art on the home page's "Cara mendaftar": a background for each card and illustrations instead of icons.
Decision: Steps 1–3 show small painted scenes with people (briefs 046–048 rewritten: landscape 4:3, ≤ 800 px, ≤ 110 KB) instead of still-life icons. Each card gets an art background (`.kartu-langkah`, new SVG brief 072: a top band and one botanical corner per card, `#000` masks painted with the brand colour). Until Codex delivers, the cards use an interim background built from the existing batik patterns and the old icon fallback. The section heading shows painting 021.
Consequences: The `langkah` batch is 046–048 + 072 and ships together. The alt texts in `Situs.homeStepAlts` already describe the new scenes.

## D-091 — The address always comes with a map preview (2026-11-24)
Status: accepted (user, 2026-11-24)
Context: When no Google Maps embed is pasted in Identitas Sekolah, visitors only saw a "Buka petunjuk arah" link.
Decision: Without an embed, the home page shows Google's keyless search map for "school name, address" (`map_search_embed_url()`). Below `lg` the preview sits inside the address card; from `lg` the large map stays beside the contacts. A pasted embed still wins.
Consequences: The fallback map depends on how well Google finds the address; schools get a better pin by pasting the embed.

## D-092 — Public footer and top bar (2026-11-24)
Status: accepted (user, 2026-11-24)
Decision: The footer's "Tautan" lists only Cek Status, Tanya Jawab and Panduan (each when its module or content is on). The parent organisation (logo + "Di bawah naungan", LP Ma'arif NU for the first client) is the right-hand column on desktop and the last block above the copyright bar on phones. The green top bar shows from `md` only; on phones the drawer carries the same links (staff sign-in, phone, email, social media).

## D-093 — The official name is "Sistem Penerimaan Murid Baru (SPMB)" (2026-11-24)
Status: accepted (user, 2026-11-24)
Decision: The default tagline (page title, link previews, hero line) is "Sistem Penerimaan Murid Baru (SPMB)", not "Penerimaan Murid Baru". A migration updates installations that still carry the old default; a tagline the school wrote itself is kept. The first client's branding pack and share image use the new name.

## D-094 — Minified HTML, CSS and JavaScript; sources stay readable (2026-11-24)
Status: accepted (user, 2026-11-24)
Decision: Every HTML response goes through a global after-filter (`minifyhtml`, `App\Libraries\HtmlMinifier`) that removes indentation and comments but keeps `pre`, `textarea`, `script`, `style` and `whitespace-pre*` blocks. CSS and JS were already built minified from `resources/` (Tailwind `--minify`, esbuild), and SVGs since D-086. Views and sources are never minified in the repository. Nginx still gzips on top.

## D-095 — Dashboard bottom bar ends with Pengaturan; link to the website (2026-11-24)
Status: accepted (user, 2026-11-24; changes the last slot of D-081)
Decision: The fifth item of the dashboard's mobile bottom bar is "Pengaturan": the first settings page the user may open, highlighted on any settings page. Users without settings access keep the "Menu" button there; for everyone the menu also opens from the button in the top bar. The dashboard has "Lihat halaman depan" (opens the public website in a new tab) in the top bar from `sm` and at the bottom of the side menu. Form fields side by side share their row tracks (CSS subgrid), so a long label no longer pushes its input lower than the one next to it.

## D-096 — Home contacts on the left, the map on the right (2026-11-24)
Status: accepted (user, 2026-11-24; changes the layout part of D-085 and D-091)
Context: The user asked for the map on the right, a tidier contact block, a map icon and a better map on phones.
Decision: "Lokasi dan kontak" shows the contacts (address, phone, WhatsApp, email) as one card with dividers and small round icon badges (the WhatsApp row uses the WhatsApp mark until Codex delivers the painted icons), and one map card beside it on the right from `lg`. On phones and tablets the same map follows the contacts at full width; there is no second, smaller map inside the address card any more. The map card has a caption with a map icon ("Peta lokasi …") and a "Buka petunjuk arah" button. Without any map (no embed and no address) the directions link is not shown.
Consequences: One `<iframe>` per page instead of two. `art_icon()` accepts a brand icon name (e.g. `whatsapp`) as its fallback.

## D-097 — Staff guides only inside the dashboard; search inside guide and Q&A pages (2026-11-24)
Status: accepted (user, 2026-11-24; changes the public guide list of FR-PLT-06)
Context: The user asked that the guides for Panitia, Admin Sekolah and Super Admin are not public but shown inside each role's own panel, and that Tanya Jawab and Panduan get a search box inside the page.
Decision: The public site keeps only guides without a Shield group (today: "Calon Murid dan Orang Tua"); `/panduan` opens it straight away while it is the only one. Staff guides live at `/admin/panduan/<peran>` (sign-in required, admin layout, sidebar item "Panduan"). Each staff member reads the guide of their own role; Super Admin (Arumi Studios, who supports every role) may read all staff guides. Another role's guide answers 404. Old public addresses (`/panduan/panitia`, `/panduan/admin-sekolah`, `/panduan/super-admin` and the old merged slugs) redirect with 301 to the dashboard address, which asks for sign-in first. Guide pages and Tanya Jawab get a search box (`partials/cari_halaman`, `initPageSearch` in `ui.js`): while typing, parts that do not contain all the words hide (guide: each `##` section; Q&A: each question, and a topic with no match), matches are marked, folded sections and answers open, contents links to hidden parts hide, and a polite live message says how many parts match. Clearing the box (or Escape) puts the page back. The box is hidden without JavaScript.
Consequences: Staff guide content is no longer readable by search engines or visitors. Links to the staff guide from the dashboard (user menu, bottom bar, welcome card, error pages for staff) point to `/admin/panduan`.


## D-098 — "Surat Keterangan Aktif" and example files per document (2026-11-25)
Status: accepted (user, 2026-11-25)
Context: The user asked for two applicant uploads, a photo and a letter from the SD/MI stating the child is still a pupil there, and for an optional template/example per document. The first client sent its letter template (`Surat_Keterangan_Aktif.doc`).
Decision: A new default document type "Surat Keterangan Aktif dari SD/MI" (code `sk-aktif`) is required and may be handed in later, like Rapor/SKL; a migration adds it to existing installations unless the code already exists. "Pas Foto" already was a default type (images only). Every document type can carry one example file (PDF, Word or image) that the school switches on or off; applicants download it from the document list and the requirements page. The first client's letter ships in its client pack and the branding command installs it; other schools upload their own.

## D-099 — "Persiapan sistem" checklist on the dashboard (2026-11-25)
Status: accepted (user, 2026-11-25)
Decision: The dashboard shows what is still missing before the system runs fully: identity (name, logo, address, phone/WhatsApp; email, map and social links as suggestions), registration (academic year, waves, an active wave, online registration, document list), placement test (rooms, sessions), website answers still marked `[ISI SEKOLAH`, staff accounts (Admin Sekolah, Panitia, own 2FA as a suggestion) and the server upload limit. Each step links to the page that fixes it and is shown only to users who may open that page; steps of switched-off modules are left out. The card shows for Admin Sekolah and Super Admin, highlights the next required step, and folds closed once everything is done.

## D-100 — Folding cards in the dashboard and on settings pages (2026-11-25)
Status: accepted (user, 2026-11-25: "both")
Decision: Dashboard cards and settings sections are native `<details>` cards (`lipatan_buka()` / `lipatan_tutup()`) that open and close by their title, also without JavaScript. The browser remembers each card's state per page; a card that holds a validation error always opens. Pages with several cards get "Buka semua / Tutup semua".

## D-101 — "Kondisi server" page for Super Admin (2026-11-25)
Status: accepted (user, 2026-11-25)
Decision: A read-only page `/admin/pengaturan/kondisi-server` (permission `sistem.server`, Super Admin only) shows the effective upload limit compared with the largest document limit, PHP limits, extensions, writable folders, disk, memory, database and app facts, each with a status (Aman, Perhatian, Masalah, Info) and a hint. Technical terms are allowed there (super-admin screen).

## D-102 — Settings and form pages use one column of full-width cards (2026-11-25)
Status: accepted (user, 2026-11-25: option C; replaces the two columns of cards from xl in `.form-lebar`)
Context: Two cards side by side read in a zig-zag, leave holes when one is folded, and squeeze the fields inside.
Decision: Every admin form and settings page shows its sections one below the other at full width; fields inside a card still sit side by side. From 2xl (1536 px) a sticky rail beside the form ("Isi halaman") lists the sections (highlighting the one in view, a red dot on sections with errors), carries "Buka semua / Tutup semua" and repeats the save button. Summary pages (dashboard, visitor statistics) keep several cards per row; list pages keep full-width tables; phones are unchanged.

## D-103 — "Berita singkat": rotating news under the top menu (2026-11-25)
Status: accepted (user, 2026-11-25)
Decision: Website → Berita singkat holds several short news items (text up to 160 characters, optional link, optional show-from/until dates, shown/hidden, order). When switched on (default off) a slim bar under the public header shows one item at a time and moves to the next automatically (speed 3–30 s, default 5). It pauses on hover, focus and in a hidden tab, has previous/pause/next buttons, does not rotate under reduced motion, and lists all items without JavaScript. Hidden when off or when no item is active today.

## D-104 — Popup on the home page only (2026-11-25)
Status: accepted (user, 2026-11-25: "flexible: once, every visit; home page only")
Decision: Website → Popup beranda (default off): title, text (Tanya Jawab formatting), optional image, optional button (label + link), optional attachment (PDF/Word/Excel), show-from/until dates and frequency: once until the popup changes, once a day, or every visit. Every save is a new version, so "once" shows again after an edit. It appears only on `/` as an accessible dialog; dismissal is remembered in the browser per version and frequency. Admins can preview it at `/?popup=pratinjau`, even while it is off.

## D-105 — Editable footer links; social and WhatsApp icons in the footer (2026-11-25)
Status: accepted (user, 2026-11-25; changes the fixed "Tautan" list of D-092)
Decision: Website → Tautan bawah website manages the footer's "Tautan" column (label, internal path or https address, order, shown/hidden, up to 12, "Kembalikan ke bawaan"). The default list and the rule that links to switched-off pages are hidden stay. Under the school's logo, name and slogan the footer shows round icon buttons for the filled-in Instagram, Facebook, YouTube, TikTok and WhatsApp links. Public layout panel slots: `public_top`, `public_home`, `public_footer`.

## D-106 — Visitor statistics without personal data (2026-11-25)
Status: accepted (user, 2026-11-25; implements D-009/D-053)
Decision: Public page views and unique visitors per day are counted from a one-way hash of IP and browser with a salt that changes every day; no IP address, browser string or other personal data is stored, and bots, the staff area and signed-in staff are skipped. Admin Sekolah sees a summary, a chart and the most opened pages (module Analitik, permission `analitik.view`) plus a dashboard card; the public footer shows visitors today, this month and in total (setting, default on).

## D-107 — Step-by-step registration form; guardian question; explicit consent (2026-11-25)
Status: accepted (user, 2026-11-25)
Decision: The public registration form is one form shown as five steps (Data calon murid, Alamat, Orang tua atau wali, Sekolah asal, Periksa dan kirim) with a numbered stepper joined by a line (compact "Langkah 2 dari 5" with a progress bar on phones); each step is checked before moving on, the last step is a summary with "Ubah" links, and without JavaScript it is one long page. The guardian part first asks whether the child lives with or is cared for by a guardian ("Tidak ada wali" by default); guardian fields appear and are checked only with "Ada wali", where the guardian's name is always required (`applicants.has_guardian`). The parent/guardian ticks an explicit consent box before sending (checked on the server too). The admin form keeps one page with the same question.

## D-108 — "Cara mendaftar" as a timeline; a complete example applicant (2026-11-25)
Status: accepted (user, 2026-11-25)
Decision: The home page steps are an ordered timeline: numbered circles joined by a line (horizontal from `md`, vertical on phones) with the painted scenes kept. Demo data (`spmb:install --demo`) includes "Contoh Lengkap – Aisyah Putri Ramadhani", an applicant with every field filled, a guardian, all documents uploaded and valid, so staff can see what a complete record looks like.

## D-109 — Public site in Indonesian, English and Arabic (2026-11-25)
Status: accepted (user, 2026-11-25; extends the language rule in CLAUDE.md for the public site)
Decision: The whole public site (every page a visitor or applicant sees, including registration, Cek Status, the applicant page and the parent guide) is available in Indonesian (default, at `/`), English (`/en/…`) and Arabic (`/ar/…`, right to left). A small switcher (top bar, drawer, footer) changes language and is remembered. Text the school types (slogan, Tanya Jawab, news, popup, footer link labels, document names and descriptions, wave names) gets optional English and Arabic fields; when empty, the Indonesian text shows. The staff dashboard, PDFs (card, attendance sheet) and data entered by applicants stay Indonesian. Claude's draft translations go live directly (the school may correct them later); each extra language can be switched off by the school.
Consequences (implementation, 2026-11-25): the `en/`/`ar/` prefix is stripped before routing and `site_url()` adds the current prefix (staff paths, files and `base_url()` never get one; prefixed staff or file addresses answer 301 to the plain address). Translations fall back per key to Indonesian. A remembered language never redirects: visitors arriving on an Indonesian address see a small "Continue in English" bar, so search engines and shared links always get the language of the address. A switched-off language redirects (302) to Indonesian; the switches are `School.languageEn` / `School.languageAr` in Identitas Sekolah. Arabic uses Noto Sans Arabic (self-hosted, OFL) and Western digits. PDFs and the card QR stay Indonesian. Visitor statistics count `/en/jadwal` and `/jadwal` as one page. Not translatable yet: occupation/income lists, `Tes.instructions`, the school name. See `docs/i18n.md`.

## D-110 — "Tanya Asisten": help widget with quick choices, Q&A search first, AI last (2026-11-25)
Status: accepted (user, 2026-11-25)
Context: The user asked for an AI chatbot limited to SPMB, then suggested saving cost by pointing to existing help first or offering choices at the start.
Decision: A chat widget for public visitors and on the applicant's page, off by default. It answers in this order: (1) quick choices at the start (Cara daftar, Persyaratan, Jadwal, Biaya, Cek status, Hubungi panitia) open the right page or a saved answer; (2) a typed question is matched against the school's own Tanya Jawab first and shows that answer with a link; (3) only when nothing matches, or the visitor asks for it, an AI answers, using only the school's own content (Q&A, requirements, waves, contacts, parent guide) and refusing other topics; it never looks up applicant data. When the AI cannot answer, or a limit is reached, the widget hands over to the committee's WhatsApp. Limits count AI answers only: 10 per visitor per day and 300 for the whole site per day (both changeable). Providers are a list of OpenAI-compatible connections (base URL, model, API key stored encrypted) used in rotation with automatic failover on quota or errors; Super Admin manages providers, keys, limits and the on/off switch for AI (the widget can run on quick choices and Q&A search alone). Questions are logged without IP so the school can improve Tanya Jawab. The widget says it is automatic and asks people not to type NIK or other personal data. The mascot is a painted pelita (Codex 073; the first client gets a Kudus-carving variant, 074); a school may upload its own picture.

Consequences (implementation, 2026-11-25): module Asisten. Permissions `asisten.atur` (Admin Sekolah: widget on/off, greeting, quick choices, picture, question log) and `asisten.ai` (Super Admin: connections, keys, limits, AI on/off). Every connection failure (429, 5xx, timeouts, 401/404, unreadable replies) fails over and rests that connection for 5 minutes. Long numbers and e-mail addresses are masked in the browser and on the server before a question is matched, sent or stored. The model signals "not covered" with `[[TANYA_PANITIA]]`, which shows the WhatsApp button prominently. Public pages carry no CSRF token; the widget fetches one when first used, so page views start no session. New public layout slot `public_end`.

## D-111 — National region list; "Statistik" for school planning (2026-11-25)
Status: accepted (user, 2026-11-25)
Decision: The full list of Indonesian administrative regions (Kepmendagri 300.2.2-2138/2025: 38 provinces, 514 regencies, 7,265 districts, 83,345 villages; source `cahyadsn/wilayah`, MIT) ships as default data like the SD/MI list (D-058). The registration form picks the applicant's address province → regency/city → district → village from that list (search as you type), storing the codes and official names; older free-text addresses are matched once where possible. A staff-only Statistik module (Admin Sekolah, `laporan.view`) shows, filterable by academic year, wave and status: applicants per home village/district/regency (drill down), origin schools per district with a regency switch, parents' occupation and income, guardian present, gender, religion, age, SD vs MI and public vs private origin, online vs at school, registrations over time and document completeness, plus a few cross-tabs (e.g. income per wave or per district). Groups smaller than 3 show as "< 3". Charts are bars and tables, no map coordinates. Test-score analysis follows after a separate interview on score entry.

Consequences (implementation, 2026-11-25): table `ref_wilayah` (version 2026-02-13: 38 provinces, 514 regencies/cities, 7,285 districts, 83,762 villages), imported by `referensi:import --bawaan`; display form shortens only "Kabupaten X" to "Kab. X". Public lookups `/wilayah/daftar` and `/wilayah/cari`. Applicants get `province_code`…`village_code`; text columns hold official names. Old typed addresses are matched only on purpose (`referensi:cocokkan-alamat` or Referensi → Alamat pendaftar, with preview), never automatically. Optional `School.regionCode` preselects the school's regency. Statistik is one page of folding groups (`laporan.view`; CSV needs `laporan.export`); counts below 3 are masked, though a masked cell can sometimes be derived from totals (documented). Module route auto-discovery is off, so switched-off modules answer 404.

## D-112 — One server flow: check first, setup works on fresh and busy servers, `spmb up` (2026-11-25)
Status: accepted (user, 2026-11-25: "logika pengaturan docker dari cek server awal, fresh atau sudah ada docker, sampai web jalan, tanpa mengulang prompt")
Context: Every new server or new compose file meant explaining the server again. `setup.sh` assumed a fresh server: it replaced `daemon.json` and restarted Docker (stopping running containers) and switched ufw on even when other services listened publicly.
Decision: `deploy/server/check.sh` (also `spmb check`) is the first command on any server. It is read-only, reports the server's state S0…S9 (fresh, in use, snap Docker, set up, tunnel, repository, staging, production, live) and prints the next command; `setup.sh` leaves a marker `/opt/apps/.server-setup`. `setup.sh` works on a server already in use: it keeps existing Docker packages (docker-ce or Ubuntu's docker.io, adding Compose/Buildx; snap Docker is refused and moved by hand), merges `live-restore` and log limits into an existing `daemon.json`, never restarts Docker while containers run (reload instead), and does not switch ufw on while a public service is not in `ALLOW_PORTS` (`FIREWALL=on|off` overrides). `spmb up <env> [domain] [ref]` takes an environment from wherever it is to a running site (init, deploy or restart the same image, first Super Admin), safe to repeat. Other Docker apps on the same server follow fixed rules (folder `/opt/apps/<app>`, a port line in `/opt/apps/PORTS`, publish on 127.0.0.1 only, own project/network/volumes, health checks, log limits, own deploy key, tunnel route) with `deploy/templates/app.compose.yaml` as the starting point. `docs/server-playbook.md` holds the flow.

## D-113 — Fast parallel tests: migrate once, reset touched tables, one database per worker (2026-12-02)
Status: accepted (user, 2026-12-02)
Context: The suite (659 tests) took 16 min in a cloud session and 9–13 min in CI. Coverage was already off; about 1.2 s of every ~1.5 s test was CodeIgniter's `$refresh` rolling back and re-running all 37 migrations before each test. paratest needs PHPUnit 11 (28 package upgrades), so it was not added.
Decision: Database tests use `Tests\Support\Database\FastDatabase`: the test database is migrated once per PHPUnit process; before each test only the tables that hold rows or whose AUTO_INCREMENT moved are truncated and refilled from the post-migration snapshot; a change in the migrations table or in the column/index list (a test that drops a table) rebuilds the database (drop all, migrate). Tests that run a migration's `up()`/`down()` keep the plain `DatabaseTestTrait`. `composer test` runs `scripts/test-parallel.php`: one PHPUnit process per CPU core, files spread by last measured time (`build/test-times.json`), each worker on `<tests database>_<TEST_TOKEN>` and cache prefix `test<TEST_TOKEN>_`, both emptied at the start of a run by `tests/_support/bootstrap.php`. A PHPUnit extension gives every test fresh request-level services (auth, settings, language, request, response, session, validation, renderer) and an empty session. CI keeps MySQL data on tmpfs and caches Composer; cloud sessions tune MySQL for tests (buffer pool ~27% of RAM, no per-commit fsync, no binlog, no doublewrite) in `.claude/cloud/setup.sh`.
Consequences: full suite 16 min 9 s → 72 s on 4 vCPU (one-process run: about 4.5 min). Parallel runs exposed order-dependent tests (a signed-in user, cached settings and the Arabic locale leaking from one test to the next; the card-check throttle counter shared through the file cache; leftover tables of an aborted run); these are now reset centrally, so tests must not rely on another test's state. `composer test:serial` keeps the one-process run; `composer test:affected` runs only tests for changed files. A unit test rejects new duplicate migration timestamps (three existing pairs stay, renaming them would re-run them on production).

## D-114 — Parallel agent work: coordinator, waves of three, coordinator-owned shared files, batch-branch merges (2026-12-02)
Status: accepted (user, 2026-12-02)
Context: Most merge conflicts came from hand-maintained shared files: `docs/progress.md` (15 of the last 30 merged PRs), `CHANGELOG.md` (14), `ai/README.md` (10), `docs/decisions.md` (9); three migration timestamp pairs collided. The repository is user-owned, so GitHub's merge queue is not available.
Decision: One coordinator per session runs at most 3 sub-agents per wave (4 vCPU), each in its own worktree (`scripts/agent-worktree.sh`, own test database) with a fixed file list that does not overlap another agent's. Sub-agents run only affected tests (`--affected=<batch> --workers=2`), commit locally and never push. Only the coordinator edits shared files (progress, changelog, decisions, requirements/roadmap/architecture, `ai/README.md`, dependency manifests, `AuthGroups`, `.github/`, `.claude/`) and hands out D-numbers and migration timestamps; agents propose such changes in their report. Merge rule: an agent branch is merged into the batch branch when its tests pass and the merge is clean, without a "must be up to date" rule; after each wave the coordinator runs the full suite, pushes, waits for CI with `scripts/ci-wait.sh` in the background and fixes forward if it turns red. One PR per batch into `main`, merged by Arumi Studios. Agent rules, commits and PRs stay English; UI stays Indonesian. Procedure and prompt templates: `docs/coordination.md`; `CLAUDE.md` is kept to 60 lines.

## D-115 — Classes chosen before the form (2026-12-07)
Status: accepted (user, interview round 2, stage 1; school specification §4A)
Decision: An applicant picks a class (for the first client "Kelas Reguler", code 1, and "Kelas Tahfidz", code 2) before the registration form. The list of classes (name, one-digit code, description, active, order) is a setting per installation, so other schools can have other classes or none. The class is stored per registration with the initial class code kept apart from the current class; staff filter by class; a change after registration needs a reason and is audited.

## D-116 — Final statements per class (2026-12-07)
Status: accepted (user, interview round 2, stage 1; refines D-107)
Decision: The last step shows the statement "data yang diisikan benar" for every class plus the extra statements of the chosen class (Tahfidz: "siap dan bersedia untuk mondok"). All start unticked; the send button stays disabled until every required statement is ticked and turns off again when one is unticked; changing the class or data before sending clears the ticks. The server checks the same rule and refuses the request without issuing a number. Each statement is stored per registration with its text, version, answer and time (`consent_records`, never deleted). Privacy and WhatsApp notices stay information, not extra ticks.

## D-117 — Number tokens for wave and class; first client uses YYGCNNN (2026-12-07)
Status: accepted (user, interview round 2, stage 1; extends D-031, D-049)
Decision: The number format gains a token for the initial wave number and one for the initial class code. The first client's format is year (2 digits), wave, class, sequence of 3 digits, e.g. 2711001; one counter per admission year for all classes, methods and waves, never reset when the wave changes, never reused, unchanged when data, class, session or wave change later. When the sequence would exceed its digits (999) issuing stops with a clear message; staff are warned as the count nears the limit.

## D-118 — Two uploads inside the form; other documents on paper (2026-12-07)
Status: accepted (user, interview round 2, stages 1–2; refines D-036, D-043, D-098)
Decision: The registration form gets a documents step: the letter from the SD/MI (PDF/JPG/PNG, up to 5 MB, with the download button for the school's template and the notice that the SD/MI's own format is accepted too; no format choice, no format field) and a recent photo (JPG/PNG, up to 2 MB) are required before a number is issued; files are held as a temporary draft until the registration is saved. Document types get a kind, upload or paper, and per kind when it is due (at registration when assisted, at re-registration when self-registered). Staff record receipt of each paper document (date, officer, note); a document already received is never asked for again. For the first client KK, birth certificate, father's and mother's ID cards, child ID card and certificates are paper documents.

## D-119 — Assisted registration on the public form (2026-12-07)
Status: accepted (user, interview round 2, stage 2; refines FR-REG-02)
Decision: Staff at school help parents on the same public form; the form asks the method ("mandiri" or "dibantu di sekolah"), stored as information only, never as a permission. The dashboard form for staff stays as a backup (quota full, corrections) and is labelled so. Choosing "dibantu" does not mark paper documents as received.

## D-120 — Extra applicant fields (2026-12-07)
Status: accepted (user, interview round 2, stage 2; extends D-037)
Decision: New fields, each with the usual setting (required, optional, staff only, hidden): RT, RW, postal code, child order, number of siblings, owner of the main WhatsApp number (father/mother/guardian/other; required by default), alternative phone number, achievements (text). School type and NPSN come from the SD/MI list.

## D-121 — Waves with time, status and dates (2026-12-07)
Status: accepted (user, interview round 2, stage 2)
Decision: Waves open and close at a date and time (Asia/Jakarta), may not overlap within a year, and show a status derived from time and settings (belum dibuka, aktif, ditutup, selesai). Each wave holds an announcement time, re-registration start and end, and a "test schedule to be announced" flag that prints "Jadwal tes pemetaan akan diinformasikan melalui website resmi SPMB dan WhatsApp yang terdaftar" on the card until a seat is assigned. The wave is set by the server from the time the form is saved.

## D-122 — Applicant access stays; OTP later (2026-12-07)
Status: accepted (user, interview round 2, stage 3; confirms D-034)
Decision: Number + birth date and the private link remain the applicant access (the school's "equivalent mechanism"). A one-time code by WhatsApp is added as an option once a WhatsApp provider is connected (D-125).

## D-123 — Test components and scores (2026-12-07)
Status: accepted (user, interview round 2, stage 3; replaces the "separate interview" note of D-111)
Decision: Test components are configured per academic year (score with min/max and optional weight, or a grade; e.g. academic, literacy, numeracy, religion, Qur'an reading, interview, recommendation). Staff enter results per session roster; a result per applicant moves draft → approved → published, with versions. The test never decides admission by itself. Attendance gains "selesai".

## D-124 — Announcements and personal results (2026-12-07)
Status: accepted (user, interview round 2, stage 3)
Decision: Announcements per year and optional wave, with draft, approval and a publish time; general announcements are public. An applicant's own result appears on their status page only after the access check and only from the publish time; wave 3 may publish per group (filter) or per applicant. Drafts never leak.

## D-125 — WhatsApp in two steps (2026-12-07)
Status: accepted (user, interview round 2, stage 3; replaces "later" for FR-PLT-09)
Decision: First, buttons that open WhatsApp with a ready message (no provider). Then a provider-neutral sending module: templates, recipients by wave, session, class, status, instalment, equipment or individual, queue, de-duplication, retries, delivery log and a provider webhook. The school chooses and pays the provider. A failed message never undoes a registration or publication.

## D-126 — Economic data only in the re-registration interview (2026-12-07)
Status: accepted (user, interview round 2, stage 4; replaces the form part of D-048)
Decision: Occupation, income, education and dependants are not asked on the public form (the fields become "staff only"). At re-registration staff fill a parent/guardian interview tab, which can be saved as a draft and resumed: per parent/guardian occupation, education, income as an amount or a band (never both) with a status that keeps known, no income, unknown and not applicable apart, plus dependants, notes, status, time and officer. Reading or changing it needs a special permission. Income never appears on cards, announcements, WhatsApp, receipts, re-registration proofs or general exports; Statistik shows only totals (groups below 3 hidden, D-111). The interview is not a selection test.

## D-127 — Re-registration module (2026-12-07)
Status: accepted (user, interview round 2, stage 4; replaces FR-DU-01)
Decision: Staff find the applicant by number or QR, check paper documents, run the interview, record payments and equipment, and confirm re-registration with a PDF proof (identity, date, document status, payment, equipment, officer, notes; no income). Statuses are stored separately per area: registration, documents, test, result, re-registration (belum, dalam proses, sudah, mengundurkan diri, batal), payment, equipment, administration (belum lengkap, lengkap, ditutup) and interview (belum, dalam proses, selesai, pengecualian disetujui). Exceptions need a reason. Whether re-registration may be "sudah" while instalments are still open is a setting.

## D-128 — Payments as bookkeeping (2026-12-07)
Status: accepted (user, interview round 2, stage 4; a payment gateway stays "later", FR-PLT-10)
Decision: Module Pembayaran: fee components per year, discounts and scholarships, one invoice per registration with snapshot lines, instalment plan and due dates, payments (cash or transfer, reference, optional proof, officer, verification, idempotency key) with a receipt PDF each, corrections and refunds as separate entries with reason and approval (never deletes). Amounts in DECIMAL. Status from the balance: belum bayar, cicilan, lunas, lebih bayar, bebas biaya. Changing a fee never changes existing invoices.

## D-129 — Equipment with checklist and stock (2026-12-07)
Status: accepted (user, interview round 2, stage 4; replaces FR-SRG-01/02)
Decision: Module Perlengkapan: items and variants (sizes) in settings, packages per year, per-student entitlements with extra items for one student, hand-overs and returns as movements (partial shows "Sebagian"), stock in/out/correction in one transaction with the hand-over and never negative, receipt and "not yet received" lists. The first client's ten default items: kain seragam, bet seragam, ikat pinggang, kaos kaki putih, kaos kaki hitam, dasi, topi, iket kepala, baju koko, sarung batik sekolah.

## D-130 — More staff roles (2026-12-07)
Status: accepted (user, interview round 2, stage 5; replaces the role list of D-063)
Decision: Roles: Super Admin (developer), Admin Sekolah, Panitia, Bendahara (payments and finance reports), Pimpinan (dashboard, Statistik and reports, read only), Petugas Perlengkapan (equipment and stock), Petugas Tes (attendance and score entry), and the applicant access (Siswa). One user may hold several roles; checks stay permission-based (D-014). The interview permission is separate from all roles and granted per user.

## D-131 — No technical handover to the school (2026-12-07)
Status: accepted (user, interview round 2, stage 5; confirms D-017 and D-063 for Super Admin)
Decision: The school does not receive the source code, repository, Super Admin, server, hosting, domain or backup access; all of that goes through the developer (Arumi Studios). The school works with its own Admin Sekolah and staff accounts and gets user guides; requests in the specification's handover list are answered by the developer on request.

## D-132 — Frontend in React through Inertia on CodeIgniter 4 (2026-12-07)
Status: accepted (user, interview rounds 2 and 3); details proposed in `docs/interview/round-03.md`
Context: The user holds licences for shadcn studio and Hugeicons and allows a total overhaul.
Decision: Every page, public and admin, is rebuilt in one switch as React + TypeScript with shadcn/ui and shadcn studio blocks, Hugeicons for icons, Tailwind CSS v4, built with Vite. CodeIgniter 4 stays the backend (routes, permissions, business logic, PDFs, tests, Docker deploy) and serves pages through the Inertia protocol with a small in-house adapter; public pages are server-rendered for search engines and slow phones. Replaces Flowbite (D-010, D-018) and Lucide (icon part of D-070) once the switch lands; the visual rules of D-070 otherwise stay, and D-109 languages stay.
Consequences: shadcn studio and Hugeicons Pro are commercial: the developer's licence keys are needed to install them (never committed), and `THIRD_PARTY_NOTICES.md` records them (D-017 asks for approval of commercial terms: given by the user). Node becomes needed at run time for server rendering. All view tests are rewritten.

## D-133 — Database restructured to the school's ERD (2026-12-07)
Status: accepted (user, interview round 3)
Decision: The schema follows the school's design: students (master identity) separate from yearly registrations, academic_years, registration_waves, origin schools, guardians, registration_history, consent_records, document types/student documents/versions, test rooms/sessions/assignments/components/results/summaries, announcements, re-registrations and interviews, fees/invoices/payments, equipment, notifications. Our own conventions stay where the document is silent (audit trail, permissions, settings, region and SD/MI lists). Existing data (installations already live) is moved by migrations.

## D-134 — Everything ready before wave 1 (2026-12-07)
Status: accepted (user, interview rounds 2 and 3; risk accepted)
Decision: The React switch, the ERD restructure and all features of D-115…D-130 are built for the opening of wave 1 (planned 1 January 2027), as one release.
Consequences: About 3.5 weeks for a rewrite plus new modules; the developer accepted the risk of a late or unstable opening. Work runs in parallel batches (D-114) and the current system stays deployable until the switch.

## D-135 — Art style: 3D isometric vector (2026-12-07)
Status: accepted (user, 2026-12-07; replaces the painted storybook style of D-027 and the painting parts of D-055, D-075, D-082); details proposed in `docs/interview/round-03.md`
Decision: All illustrations, scene art, home-page art, step art and empty/error states are redrawn as 3D isometric vector art (clean geometric shapes on an isometric grid, flat shading with soft light/shadow faces). Every existing painting is replaced; none is mixed with the new style. Codex still makes the assets from briefs in `ai/` (D-073: santri, Islamic, Nahdlatul Ulama, Indonesian, Bhinneka identity stays) and `ai/style-guide.md` is rewritten for the new style. Brand colour stays swappable.

## D-136 — Licensed shadcn studio and Hugeicons Pro sources live in `pro/` (2026-12-07)
Status: accepted (user sent the licensed packages, 2026-12-07; same model as D-018)
Decision: The developer's shadcn studio package (blocks, components and themes in Radix and Base UI variants, TSX) is kept in `pro/shadcnstudio/` and the Hugeicons Pro SVG set (Rounded: Stroke, Solid, Bulk, Duotone, Twotone; Sharp: Stroke, Solid) in `pro/hugeicons/`, both unchanged, as a reference. The app copies and adapts the components it needs into its own source (Radix variants by default) and compiles only the icons it uses from a list, as `resources/icons.json` does for Lucide today. `pro/` is excluded from the Docker build context and from asset builds. The repository stays private; Pro source is never published or given to clients.
Consequences: The repository grows by about 215 MB on disk (well compressed in git). Making the repository public would need `pro/` and `flowbite/` removed from history.

## D-137 — Flowbite removed; shadcn studio's UI and UX; any React library; phones follow the web (2026-12-07)
Status: accepted (user, 2026-12-07; replaces D-010, D-018 and the mobile-only navigation of D-081; refines D-132)
Decision: Flowbite is dropped: the licensed `flowbite/` reference is deleted now; the open-source `flowbite` npm package goes when the React switch lands (the current views still use it until then). Layout, navigation, forms, tables and states follow shadcn studio's blocks and patterns, for the public site and the dashboard. Any library of the React ecosystem may be used where it helps (the licence check of D-017 still applies). The design starts from the web layout and phones follow it: the same structure and patterns shrink responsively (e.g. the shadcn studio sidebar becomes a sheet), with no separate phone-only patterns such as the bottom bar and right drawer of D-081; every page must still work well on a phone.
Consequences: `docs/architecture.md`, `docs/development.md`, the `spmb-ui` skill and `ai/` briefs are rewritten with the overhaul plan. Making the repository public later still needs `flowbite/` removed from history.

## D-138 — One stage per session, each session hands off a prompt (2026-12-07)
Status: accepted (user, 2026-12-07)
Context: Long conversations lose context and slow down; the overhaul (D-132…D-137) is too large for one session.
Decision: Work runs as a sequence of sessions, one stage each. A session reads `docs/next-session.md`, does that stage only, then updates `docs/progress.md`, replaces `docs/next-session.md` with the prompt for the next stage (stage, base branch or PR it depends on, files and decisions to read, scope, definition of done, the stage after), pushes and stops. Sub-agents (D-114) may still be used inside a stage. `docs/next-session.md` is a coordinator-owned shared file.

## D-139 — Every module on at the switch (2026-12-07)
Status: accepted (user, 2026-12-07; answers the stage 0 question on D-134)
Decision: The React release switches on every module for the first client, the March features included (scores, announcements, WhatsApp sending, re-registration, interview, payments, equipment, reports); no module ships switched off to be turned on later. The switch waits until all of them are done. The feature switches (Fitur page, module registry of D-020) stay in the product for other schools. WhatsApp sending without a connected provider falls back to the ready-message buttons of D-125 step 1.
Consequences: The 20 December checkpoint (`docs/overhaul-plan.md` section 6) also checks the schedule of stages 12–18; after a go there is no later fallback, so a stage running late is caught there.

## D-140 — Inertia adapter details: protocol v3, session CSRF with a mirror cookie, side-by-side builds (2026-12-07)
Status: accepted (overhaul stage 1; refines D-132 and `docs/overhaul-plan.md` 1.2–1.4)
Context: The current `@inertiajs/react` is v3 (the plan assumed v2): the first page object sits in a
`<script data-page="app" type="application/json">` tag and `flash` is a top-level page field. CI4's CSRF runs in
session mode for the old views.
Decision: The in-house adapter (`app/Libraries/Inertia`) speaks the v3 protocol. `Inertia::render($component, $props,
lang: [...])` takes the language files as a named argument (the plan's `->lang()` chain would need a custom response
class). Session flashdata goes into the page's `flash` (validation errors excluded), errors into the `errors` prop
(error bags supported). CSRF stays in session mode: every Inertia response sets a readable `XSRF-TOKEN` cookie with
the current token and `Config\Security::$headerName` is `X-XSRF-TOKEN`, so the old forms and the React client work
with the same token. Optional props are sent only when a partial reload names them. A global `inertia` filter does
the 409 version check, the 303 after PUT/PATCH/DELETE and stores Inertia visits as the previous URL for
`redirect()->back()`. Vite and the old Tailwind CLI + esbuild build run side by side into `public/build/` until the
switch (`npm run build` runs both). The React theme is `resources/css/react.css` (becomes `app.css` at the switch).
Base primitives follow shadcn/ui (MIT) because `pro/shadcnstudio` ships blocks that import them but not the
primitives themselves. Hugeicons keys are the file name (Rounded Stroke) or `name:style`.
Consequences: Stage 2 builds the layouts on this API. Tests read bodies with `$result->response()->getBody()`.

## D-141 — Isometric art format details (2026-12-07)
Status: accepted (overhaul stage 1, art agent; refines D-135 and `docs/overhaul-plan.md` 5.1–5.2)
Decision: Art uses a true 2:1 pixel grid (lines at about 26.57°, not 30°). Each asset is one SVG for light and dark,
recoloured by `--art-*` CSS tokens (dark set under `.dark`), so React must inline the SVG (e.g. a Vite `?raw` import in
the `Art`/`EmptyState` components); an `<img>` cannot be recoloured. Budget classes besides the plan's four: `page`
≤ 40 KB, `module` ≤ 25 KB, `state` ≤ 20 KB, `share` SVG ≤ 60 KB plus PNG/WebP ≤ 200 KB at 1200×630. New briefs use status
`open`; brief 010 maps to 144, and 169/170 are the empty states of academic years and class statements. Codex art
PRs go into `react` until the switch.
Consequences: Stage 2 writes `Art`/`EmptyState` to inline SVGs and adds `resources/css/art.css` (tokens) when the
first art lands; the `spmb-ai-image` skill still describes paintings and is rewritten in stage 11 (or earlier when art
arrives).

## D-142 — Stage 2 shells: public preview at `/baru`, SSR only on opt-in pages, shared shell props (2026-12-07)
Status: accepted (user, 2026-12-07: placeholder at `/baru` confirmed; overhaul stage 2; refines `docs/overhaul-plan.md` 1.2, 1.5 and 3.1)
Context: Stage 2 needs a server-rendered public placeholder, but the old home at `/` (ticker, popup, slides, 34
feature-test calls) stays in use on staging until stage 7 rebuilds it.
Decision: The React home placeholder lives at `/baru` (like the dashboard preview at `/admin/baru`); stage 7 moves
the real home to `/` and deletes the old view and its tests. A page asks for SSR explicitly (public pages only);
the PHP side posts the page object to the `spmb-ssr` service with a 1.5 s timeout and renders on the client when it
fails or is switched off. Shared props gain `languages` (enabled public languages with the current page's address
in each) and `urls` (home, dashboard, profile, password, login, logout). Flash messages stay the v3 top-level
`flash` field (`message`/`success`, `error`, `warning`, `info`) and are shown by the Toaster in every layout. The
theme (light default, D-078) is a per-browser choice in `localStorage` (`spmb-theme`), applied before paint by the
root view. New frontend libraries (all MIT): react-hook-form, zod, @hookform/resolvers, @tanstack/react-table,
sonner.
Consequences: Login, the two-step code and the password change render in React now; the old views stay as files
until their stage removes them.

## D-143 — Stage 2 conventions: layouts, sign-in hand-over, error pages, form and table kits (2026-12-07)
Status: accepted (overhaul stage 2; refines D-140, D-142)
Decision: Pages set a persistent layout (`Page.layout = (page) => <AdminLayout>{page}</AdminLayout>`); admin pages
pass `title`, `description` and `breadcrumbs`. While most admin pages are still PHP, sidebar links are normal page
loads, and a sign-in, code or password step that redirects to a PHP page answers an Inertia visit with
409 + `X-Inertia-Location` (`LoginController::fullVisit`, Shield's cookies kept). Inertia visits that end in
403/404/500 get the React page `App/Error` with that status (404 override, `/admin/akses-ditolak`, and a wrapper
around CI4's exception handler when details are hidden); normal loads keep the PHP error pages. The form kit
keeps values in react-hook-form and submits with `router.visit` (`preserveState: 'errors'`); server `errors` are
put on the fields. Data tables use `page`, `per_page`, `sort` (`-col`), `q`, `filter[key]` with server-side
whitelists (`App\Libraries\DataTable\TableParams`); search matches `%`/`_` literally. Server-rendered public
pages are indexable with hreflang links; every other Inertia page stays `noindex`. Vite's `base` is `/build/`.
Consequences: Stage 4 onwards builds settings and lists on these kits; texts of the kits can be translated with a
`Kit` language file when a public page needs them in English or Arabic.

## D-144 — Stage 3 schema choices: in-place move, placeholder pages, counter scope (2026-12-08)
Status: accepted (overhaul stage 3; refines `docs/overhaul-plan.md` 2.2–2.10 and `docs/data-dictionary.md`)
Context: Stage 3 replaces `applicants`, `waves` and `applicant_documents` in place. The old PHP pages for those
tables cannot run on the new schema, and their React pages come in later stages.
Decision:
- The interview lists and tables (`occupations`, `education_levels`, `income_bands`, `interviews`,
  `interview_guardians`) are created now, because the move needs a place for the old occupation and income
  answers (D-126). Their pages come with the re-registration stage.
- Registration numbers count per `year:<academic_year_id>` (`all` when numbers never restart). The data
  dictionary's `reg:` example is dropped.
- Every registration has a wave. A moved applicant without one gets the wave that covers their registration time,
  then the latest earlier wave, then the first wave of the year. If the year has no wave, the move creates an
  inactive "Gelombang 1" over the year's registration dates. The Statistik filter "tanpa gelombang" stays but
  matches nothing.
- `student_document_versions.sha256` may be NULL, but only for moved files that could not be read.
- The old pages are removed, not ported: the registration form, cek-status and the private link, the staff
  list, detail and add pages, waves and registration settings, the Berkas queue, review and upload panels, the Tes
  attendance, participant and per-applicant seat pages, and the Kartu and Tes panels on applicant pages. Their
  routes keep their names and permission filters and show the React page `App/Updating` ("Halaman ini sedang
  diperbarui") until their stage in `docs/overhaul-plan.md` section 4. The public site, dashboard, Statistik,
  Referensi, Tes scheduling and sessions, card printing and download keep working on the new tables.
- Statistik reads registrations through a derived table that uses the old column names. Income and occupation are
  empty there until the interview stage gives Statistik the moved answers.
- The default number format stays the generic `PMB-{YEAR}-{0000}` (white label). The first client's
  `{YY}{G}{K}{NNN}` is set in Pengaturan (stage 4).
- Document types follow D-118. `foto` (2 MB) and `sk-aktif` (5 MB) are uploads inside the form; `foto` prints on
  the card and `sk-aktif` may not follow. All other types are paper, due at re-registration for self-registered
  children and at registration for assisted ones.
- The stage was built without sub-agents. The schema steps depend on each other, so splitting them would not
  save time.
Consequences: Rolling back the stage brings back the old tables empty, so restore the backup taken before the
deploy (`docs/deployment.md`). `PendaftaranMoveMigrationTest` checks a copy of the old demo database, and
`DiperbaruiTest` checks the placeholder routes.

## D-145 — Stage 4 settings choices: field modes as one map, the years table as the source, deletes and kit conventions (2026-12-09)
Status: accepted (overhaul stage 4; refines D-037, D-115…D-121, D-126, D-130, D-143)
Context: Stage 4 rebuilt every settings, user and profile page in React with three sub-agents (D-114). Several
details were not fixed by earlier decisions.
Decision:
- Registration: form field modes are one setting `Pendaftaran.formFields` (field → required, optional, staff,
  hidden) from the registry `Modules\Pendaftaran\Libraries\FormFields`, which stage 5 uses for the form. The old
  `requiredFields`/`hiddenFields`/`staffOnlyFields` lists are read once to carry choices over. Core fields are
  fixed, NPSN and school type follow the school list, one parent or guardian name always stays. The
  `Pendaftaran.academicYear` setting is retired: `academic_years` is the source of truth (one current year, which
  cannot be archived). Occupation and income lists are not on the registration page (D-126).
- An academic year, class, statement or wave is deleted for good only while unused, so its code or number is free
  again (audit `purged`); in use means any registration or answer, soft-deleted ones included. At least one class
  stays active. Closing times are saved to the end of the minute (`:59`). The waves page reads the app clock.
- Documents: a type asked inside the form is due at registration for self-registered children; only one type
  prints on the card and it must be a JPG/PNG upload (saving one switches the others off, audited); paper types
  never sit in the form or on the card; size is typed in KB or MB and stored in KB (100 KB–10 MB). The page is
  called "Daftar Berkas".
- Users: several roles per user; the interview permission is a per-user Shield permission (none, view, view +
  edit; edit includes view), audited as `user_permissions_changed`; Super Admin is hidden from people without
  `pengguna.kelola-admin`; nobody changes their own roles or interview permission; the last active Super Admin
  cannot be demoted or deactivated. Active/inactive is an action with confirmation, not a form switch.
- Kits and conventions: settings pages use `SettingsSection`/`SettingsSections`; `RadioGroupField` and
  `CheckboxGroupField` are in the form kit. Page props with addresses are called `links` or `action`, never
  `urls` (that would replace the shared prop). Inertia visits that send JSON have the body copied into the POST
  values by the Inertia filter (true → 1, false → 0, null → empty), so controllers keep using `getPost()`;
  `forceFormData` is no longer needed. Radix selects that cannot hold an empty value use a stand-in value that the
  page turns back into empty before sending.
Consequences: Stage 5 builds the public form from `FormFields` and the settings above. Pages from stage 4 still
pass `forceFormData` in places; it is harmless and can go when a page is next touched.

## D-146 — Stage 5 choices for the public form: session-only tokens, drafts in the transaction, closed when numbers run out (2026-12-09)
Context: Stage 5 rebuilt `/daftar` in React (D-115…D-121). A few points were not fixed by earlier decisions.
Decision:
- The upload draft token lives only in the PHP session (`daftar_draft_token`), never in the page; it is made on the
  first visit or upload and removed after a successful registration. Drafts are kept for 24 hours (D-118).
- Upload drafts are moved to the child's documents inside the same transaction as the number, the consent records
  and the history (`register(..., ['draft_token' => …])`), so a failure rolls all of them back and no number is used.
- The success page data is a one-time session key, not flashdata: it survives an asset-version reload and is not
  sent in the shared `flash` prop. Reloading `/daftar/selesai` afterwards leads to Cek Status.
- Online registration is also closed when the current year's number sequence is full (`sequence_full`), so the
  page and the submit agree; the closed page names the reason and, with no open wave, when the next one opens.
- The "who fills in the form" question (D-119) sits on the class choice screen, before the five steps.
- Server checks beyond the field modes: religion is one of the six listed options; child order and number of
  siblings are 0–20; a school picked from the list copies its name, NPSN and level into the registration. Form
  posts are limited to 5 a minute per IP and uploads to 20.
- Consent records store the Indonesian statement text and its version, also when the visitor read it in English or
  Arabic (the Indonesian text is the binding one).
- End-to-end tests use Playwright from the container (not a package dependency) with Node's test runner
  (`npm run test:e2e`) against a demo install, and stable `data-testid` hooks (`daftar-*`) on the form.
- CSRF tokens regenerate after every POST, so JSON endpoints that pages call with `fetch` refresh the readable
  `XSRF-TOKEN` cookie on their answer (`Factory::setXsrfCookie`, public for this); otherwise a second upload fails.
Consequences: Stage 6 (Cek Status, private link, card) reads the access grant made at the end of registration.

## D-147 — Switched-off modules lose their routes; only `app/Config/Routes.php` loads them (2026-12-10)
Status: accepted (ported from PR #55, which went into `main` and was closed; the config change itself came with #57)
Context: Each module is its own namespace, so CodeIgniter's route discovery loaded every module's `Config/Routes.php`,
also switched-off ones: a module off on the Fitur page hid its menus but its pages still answered.
Decision: `'routes'` stays out of `Config\Modules::$aliases`; `app/Config/Routes.php` loads the routes of enabled
modules only, so a switched-off module's public and admin pages answer 404 and its named routes do not exist. A link
into another module checks `service('modules')->isEnabled()` first unless that module is core or in `requires`.
`FooterLinks` no longer collects switched-off routes itself. `ModuleRoutesTest` guards the rule.
Consequences: D-139 switches every module on for the first client, but the switches stay for other schools, so the
rule and its tests stay.

## D-148 — Stage 6 choices for applicant access and the card (2026-12-10)
Context: Stage 6 rebuilt `/cek-status`, the private link, the status page, the correction form, the card download
and the card check page in React (D-008, D-034, D-035, D-121). A few points were open.
Decision:
- A failed lookup is a flash under its own key `check_error`, shown inside the form, not a toast: the same text for
  a wrong number, a wrong date or both. Lookups are limited per IP also when the data is right. The private link
  has its own bucket at twice the lookup limit, because its token is long and random and a family on a shared
  network should not lose the link after a few lookups.
- The status page shows six areas in a fixed order. Result, payment and equipment are placeholders (group `later`,
  no status, "Belum ada") until stages 13, 16 and 17 fill them; areas of switched-off modules are left out.
- Applicants may upload a file only for an upload type that is missing (`belum`) or that the committee rejected or
  asked to fix (`ditolak`, `perlu_diperbaiki`, labelled "Perlu diganti"). Files waiting for review or accepted
  cannot be replaced, so the committee checks the same file. The applicant "send later" choice and viewing the own
  file are not offered on the new page.
- Parents may edit only `RegistrationForm::SELF_EDITABLE` (address, RT/RW, region names, postal code, phones, phone
  owner, email), limited to the fields the public form shows. Region fields are typed names; a changed name clears
  its stored code. Cancelled registrations cannot be edited. Changes are saved through `RegistrationService`, so
  the model audit records them.
- When the card is not available yet (or the registration is cancelled), `/cek-status/kartu` redirects to the
  status page with a warning instead of rendering its own page.
- The card photo is the current file of the document type marked `show_on_card` (Berkas on), unless it was
  rejected; without one the card keeps the "Tempel pas foto" box.
- `/kartu/<token>` shows only the state, number, name, class and wave (UU PDP), plus a link for staff with
  `pendaftar.view`; it is `noindex` and not cached.
Consequences: Stages 13, 16 and 17 fill their area on `/cek-status/data` by replacing the placeholder in
`CekStatus::areas()`. The old applicant-side "Kirim Menyusul" is gone until a decision brings it back.


## D-149 — Stage 7 choices for the public site (2026-12-10)
Context: Stage 7 rebuilt the home page, Persyaratan, Jadwal, Tanya Jawab and the public guides as React pages
rendered on the server (D-142), added the Asisten widget and the SEO head, in three languages (D-109).
Decision:
- Public texts of the new pages live in one file per language, `Situs/Language/{id,en,ar}/SitusPublik.php`; the old
  `Situs.*` public keys stay until a clean-up removes the unused ones.
- The props of these pages are built once in `Modules\Situs\Services\PublicSite` (waves with the status of
  `WaveResolver`, the registration banner, documents with the due date per method, questions, map, links). The
  wave clock is the app clock, so status and test dates agree. A link that cannot be used now is `null` (register
  while online registration is closed, Tanya Jawab while no question is published).
- The home hero shows the school's own photos, else its logo on a brand-tinted panel; no painting or isometric
  art on the first paint (art may come later behind a lazy image). The banner is hidden while registration is
  closed; the wave timeline says when the next wave opens.
- The footer links always come from `FooterLinks::visible()` (no longer only when Situs is on).
- The SEO head (description, canonical without query, hreflang, Open Graph, share image) comes from
  `PublicProps::seo()` passed as `viewData`; every public page passes one, including `/daftar` and `/cek-status`.
- `HtmlMinifier` does not touch the server-rendered body (`data-server-rendered`), because React needs its text
  separators to hydrate. `#app` gets `data-ready` once React has taken over; browser tests wait for it.
- Search on Tanya Jawab and the guides runs in the browser over the props (no server search); guides are sent as
  sections split at the `<h2 id>` headings (`GuideBuilder::sections()`).
- The Asisten widget is a React component fed by `PublicProps::asisten()`. It keeps the PHP widget's
  `sessionStorage` format, so a conversation survives moving between React and PHP pages; the PHP widget stays
  for PHP pages (error pages) until those move.
- Long school-typed descriptions are rendered open on the server and folded only after hydration, so they read
  in full without JavaScript.
Consequences: New public pages follow the same pattern (props service, `SitusPublik`-style language file,
`PublicProps::seo()`, SSR, a row in `tests/e2e/situs.e2e.test.mjs`). The PHP public panels (`public_top`,
`public_home`, `public_end`) and `resources/js/asisten.js` go when the last PHP public page is gone.

## D-150 — Stage 8 choices for the staff registration pages (2026-12-12)
Status: accepted (overhaul stage 8; refines D-032, D-034, D-118, D-119, D-125, D-127, D-130)
Context: Stage 8 rebuilt the dashboard home, Data Pendaftar, the registration detail, the backup form, the changes,
the Berkas queue and the card list in React with three sub-agents (D-114). Several details were open.
Decision:
- The dashboard home shows blocks by permission and module: registration counts for `pendaftar.view` or
  `laporan.view`, the upload queue for `pendaftar.verifikasi`, today's sessions for `tes.kehadiran`/`tes.atur`,
  visitors for `analitik.view`, "Persiapan sistem" for `pengaturan.sekolah`/`sistem.server`. The registration area
  counts cancelled registrations; the other counts leave them out. PHP dashboard panel slots are gone.
- The detail page is assembled from module-owned parts with fixed prop contracts (`Pages/Admin/types.ts`):
  `AdminDocuments::forRegistration()` + `DocumentsPanel` (Berkas) and `AdminChanges::props()` + `ChangeActions`.
- NIK, NISN and KK are shown in full on the detail page only with `pendaftar.edit`; the list shows a masked NISN.
  The XLSX export (`pendaftar.export`, Admin Sekolah) carries them in full but never income, occupation, interview
  data or tokens, and is audited.
- A private link can only be shown when it is made: renewing it or creating a registration with the backup form puts
  it in the session key `pendaftar_tautan_baru`, the detail page shows it once and removes it from the history.
- The backup form uses the public form's checks in a staff mode (staff-only fields shown, never required), lets staff
  pick any wave of the current year (also closed or full ones) and has no uploads; staff upload from the Berkas tab.
- Delete is a soft delete with a required reason (`registration_deleted`). Cancelling needs a note; a cancelled
  registration can go back to "Terdaftar".
- No staff action changes the documents of a cancelled registration. A verdict on an upload can be changed later.
  A paper receipt date cannot be in the future. The queue's empty status filter means "Menunggu diperiksa".
- WhatsApp messages (step 1) start with "Halo Bapak/Ibu" without a religious greeting (white label) and are shown
  also for cancelled registrations.
- Staff see the test seat on the detail page even while `Tes.scheduleVisible` hides it from applicants.
Consequences: Stages 13, 15, 16 and 17 replace the placeholder tabs of the detail page and add their areas to the
dashboard. `tests/e2e/petugas.e2e.test.mjs` needs the demo Panitia account.

## D-151 — Stage 9 choices for the Tes pages (2026-12-13)
Status: accepted (overhaul stage 9; refines D-059…D-064, D-127, D-130)
Context: Stage 9 rebuilt the Tes module in React with three sub-agents (D-114): rooms, calendar and sessions;
scheduling, participants, history and one applicant's seat; attendance and the attendance sheet.
Decision:
- Permissions stay as D-130 says: `tes.atur` (rooms, calendar, sessions, generator, automatic scheduling, settings)
  is Admin Sekolah and Super Admin only; Panitia and Petugas Tes have `tes.kehadiran` (participants, history,
  one applicant's seat, attendance). Putting an applicant in a full session needs `tes.atur` and an explicit tick;
  the server refuses it otherwise (stricter than D-064).
- The session generator keeps the checked input in a one-time session key (`tes_generator_input`, never a page
  prop); GET `buat-banyak` works out the preview without saving and the create step checks the input again. A
  changed form marks the preview out of date and the create button stays off.
- Changing a session that already has participants asks for confirmation (`errors.confirm` keeps the dialog
  open). Rooms and sessions in use cannot be deleted (button hidden, server refuses). Holiday ranges are at most
  60 days and need a name.
- One applicant's schedule page stays at `/admin/pendaftar/<id>/tes` (`tes.jadwal-pendaftar`), opened from the
  detail page's Tes tab. Cancelled registrations get a friendly refusal for every action, deleted ones a 404.
  "Belum dapat jadwal" means a registration of the year, not cancelled, without an assignment row.
- Automatic scheduling has no order option (the order of D-060 is fixed) and shows counts per wave.
- Attendance: a scan or a typed number only shows who it is; staff then tap "Catat Hadir" (face check).
  "Selesai" keeps the arrival time or sets it when none was recorded. Recording for a seat in another session is
  refused; an applicant who came to another session is moved with D-061's "move here" step (reason "Hadir di sesi
  lain", the Scheduler's checks, confirmation for a full session). A name search with one match opens the session;
  several show a list, today's sessions first. The roster filters in the browser; a number matches anywhere from
  four characters, otherwise only the last digits.
Consequences: Petugas Tes does not see the applicant's photo while scanning (the file route needs
`pendaftar.view`); a read-only photo route under `tes.kehadiran` is a follow-up. The "Catat Hadir" button on
`/kartu/<token>` (D-061) is not back yet (Kartu). A guide for the Petugas Tes role comes with stage 10.

## D-152 — Stage 10 choices for the remaining ports (2026-12-13)
Status: accepted (overhaul stage 10; refines D-061, D-087, D-097, D-110, D-111, D-130)
Context: Stage 10 ported the last admin pages (Situs, Asisten, Referensi, Riwayat, Statistik, Analitik, dashboard
Panduan) to React with three sub-agents (D-114) and removed the PHP views no page uses.
Decision:
- Lists with a manual order (Tanya Jawab, Tautan Footer, Asisten choices) use the `SortableList` kit (dnd-kit, with
  keyboard support). One `urutkan` route per list takes the full list of ids, refuses anything but the exact set,
  saves in one transaction and writes one audit entry; the old one-step `pindah` routes are gone.
- AI connection keys are never sent to the browser; the page only learns whether a key is saved (`keySaved`).
- Referensi: saving returns to the list the user came from; old filter parameters redirect to `filter[...]`; the
  regency filter needs a province. Riwayat shows readable before/after values, never raw JSON.
- Statistik: groups of 1–2 people are not sent to the browser at all (value null, shown "< 3"), stricter than
  D-111. Charts use Recharts through `components/ui/chart.tsx`, colours from theme tokens, each with a text summary
  and a table view. Pimpinan reads Statistik and Pengunjung and downloads with `laporan.export`; the Pengunjung
  settings need `pengaturan.sekolah`.
- Dashboard guides: `/admin/panduan` always shows the list, own guides first; search covers the text of all guides
  the user may read; other roles' guides are listed by name without a link and stay 404 (D-097). The old slug
  `kepala-sekolah` now points to `pimpinan`.
- Error pages (403/404/500) render the React error page on full loads too; visitors get a WhatsApp button.
- Attendance staff (`tes.kehadiran`) get a read-only applicant photo route for the scan panel, and the card check
  page `/kartu/<token>` shows the seat with "Catat Hadir", which records through the roster's own route.
- The demo install has a Pimpinan account.
Consequences: no admin page renders a PHP view; only PDFs, emails and `inertia.php` remain in PHP views. The PHP
icon helper stays for the Asisten avatar fallback.


## D-153 — Stage 11 choices: switch rehearsal, routine jobs, school setup from the pack (2026-12-14)
Status: accepted (overhaul stage 11; refines D-054, D-067, D-112, D-117, D-118, D-121, D-142)
Context: Stage 11 had to deploy `react` to staging, rehearse the data move on a copy of production and check the
wave 1 path. The session had no access to `spmb-prod`, so the server CLI was run against local Docker stacks
(`SPMB_ROOT`) in production mode: `main` with 930 registrations as "production", `react` as staging. That showed
that the first `react` deploy fails under `main`'s CLI, that nothing ran the upload-draft clean-up, that a
production copy may not go to staging (D-067), and that the client pack could not carry the school's setup.
Decision:
- **Migration rehearsal stays inside the environment.** `spmb rehearse <env> [tag]` copies the database into
  `spmb_rehearsal` in the environment's own MySQL, runs `migrate --all` with the new image as a one-off container
  whose `.env` names the copy and whose MySQL account (made for the run) can reach the copy only, prints counts
  and timings, warns if the real database's migration count changed, and drops the copy and the account.
  `spmb restore` keeps refusing a production backup on staging.
- **Routine jobs run from the host.** `spmb tasks <env>` runs `spmb:bersihkan-draf`, `analitik:prune` and
  `asisten:prune` (each on its own); `spmb-tasks@<env>.timer` runs it hourly and is enabled by `spmb init` and
  every `spmb deploy`. Later scheduled work (announcements, WhatsApp queue) joins this command.
- Compose never pulls `spmb-app`, `spmb-ssr` or `spmb-web` (`pull_policy: never`).
- **First `react` deploy:** move `/opt/apps/spmb/src` to `origin/react` by hand first (the checkout follows
  staging, so `main`'s CLI would otherwise run the deploy and miss the SSR image).
- **School setup comes from the client pack.** `spmb:branding` also reads `setup.json` (pack or client folder):
  classes with their statements, statements for every class, number format and counter scope, document type
  kinds and due dates, and waves per academic year. Loading only adds what is missing: a row that exists (even a
  deleted one) is kept, document types and settings change only while they still hold the install or config
  default; `--perbarui-setup` lets the file win. The file is validated in full and written in one transaction
  (nothing written on any error). Document types are never created or deleted from the pack.
- Riwayat shows stored codes, yes/no values, dates and linked records in words; DataTable phone cards are used
  for Data Pendaftar, Periksa Berkas, Sesi Tes, Peserta Tes and Riwayat Jadwal; the error page has "Baca Panduan".
Consequences: the first client's `setup.json` holds Kelas Tahfidz with "siap mondok", `{YY}{G}{K}{NNN}` and the
D-118 kinds (confirmed) and the 2027/2028 wave dates from the school's document (to confirm; waves already made
on `main` are kept by number). KTP ayah/ibu, KTP/KIA anak and piagam are added by the school in Daftar Berkas.
The real staging deploy and `spmb rehearse production` on `spmb-prod` are left to the owner (no server access
from a cloud session).

## D-154 — Go at the stage 11 checkpoint (2026-12-14)
Status: accepted (owner, 2026-12-14; answers the go/no-go report of stage 11, `docs/progress.md`)
Decision: **Go.** The owner gave the go on 2026-12-14 and merged PR #80 into `react` the same day. Wave 1 opens on
the React system from `react` (switch per stage 19); the no-go fallback on `main` (overhaul-plan section 6) is
dropped. Stages 12–18 follow as one-day sessions from 14 December; every module is on at the switch (D-139), so
the switch waits for all of them.
Consequences: there is no later fallback. The owner still runs the stage 11 server steps on `spmb-prod` before
20 December (checkout step, `spmb deploy staging origin/react`, `spmb rehearse production`, `spmb check`) and
reports the output in a session.

## D-155 — Stage 12 choices for test scores (2026-12-15)
Status: accepted (overhaul stage 12; refines D-123, D-124, D-130)
Context: Stage 12 built the score part of the Tes module with two sub-agents (D-114): components, entry per
session roster with versions, and approval/announcement with summaries and the applicant view.
Decision:
- Scores live in the Tes module (package "nilai", sidebar group "Nilai"), not in a module of their own; they are on
  whenever Tes is on. Permissions per D-130: `nilai.atur` (components) and `nilai.setujui` (approve, announce,
  reopen, committee note) are Admin Sekolah and Super Admin; `nilai.input` (entry) also Panitia and Petugas Tes.
  The same person may enter and approve (no four-eyes rule).
- Components belong to an academic year. Once a component has a result, its kind, min/max and grade options are
  fixed; it can be switched off but not deleted. Changing a weight or switching a component on or off recomputes
  every summary of that year, approved and published ones included.
- Entry is per test session (the list filters by date and room, today first, then past, then upcoming). Only
  children recorded present or finished get values; only drafts change there. An empty value clears a draft;
  resending the same value of a locked result is ignored, a different one refused; any invalid value fails the
  whole save. Every write raises `version` and copies the row to `test_result_versions`; one audit event per
  child. The staff note is per child (stored on each of its results) and locked once any of them is approved.
- Approval: "Setujui" takes complete rows with drafts, "Umumkan" rows whose components are all approved or
  published; a bulk request with any row not ready is refused as a whole. "Buka lagi" (reason ≥ 5 characters)
  sets an approved or announced score back to draft, clears its dates and hides it from the parent again.
- Summary (`test_summaries`): total = sum of the active score components; weighted total = Σ(score × weight) ÷
  Σ(weight), on the components' own scale; status = the least advanced active component (no result = draft). The
  committee note is `recommendation` (audited). A summary never decides admission (D-123).
- Parents see scores on the status page only when the summary is published and every active component has an
  announced value (a stale summary shows nothing, never a partial list); never notes or the committee note; not on
  cancelled registrations, never on the card. Numbers use the Indonesian format in all three languages. Admission
  results stay with stage 13 (D-124).
Consequences: stage 13 reads `test_summaries` for results and may add scores to the result area; the registration
detail's Tes tab does not show scores yet. Status tones for scores are in `resources/js/components/spmb/status.ts`
(`score`); the pages still pass their own tone.

## D-156 — Stage 13 choices for announcements and admission results (2026-12-15)
Status: accepted (overhaul stage 13; refines D-124, D-130)
Context: Stage 13 builds the Pengumuman module: announcements (general and result) and admission results, with
two sub-agents (D-114).
Decision:
- New module `Pengumuman` ("Pengumuman dan Hasil Seleksi", requires Pendaftaran), sidebar group "Pengumuman".
  Permissions per D-130: `pengumuman.kelola` (write announcements, decide results) and `pengumuman.setujui`
  (approve, return to draft, outcome settings); both Admin Sekolah and Super Admin.
- An announcement or result is visible when its status is approved or published AND `publish_at` has passed; this
  is checked at query time (`AnnouncementModel::visible()`), so scheduled publishing is exact to the minute. The
  hourly `pengumuman:terbitkan` (in `spmb tasks`) only marks due ones published, publishes their approved results
  and sets `registrations.result_status = published`.
- An applicant sees a result only through a visible result announcement it is attached to; status alone is never
  enough. Draft results on a visible announcement stay hidden.
- Outcome codes and labels live in settings (`Config\Pengumuman::$outcomes`, default diterima / cadangan /
  tidak_diterima shown as "Belum diterima"); `placedOutcomes` need a class. A code in use cannot be removed.
- Announcements (package a1): visibility and the admin labels (Draf, Terjadwal <tanggal jam>, Tayang) are worked out
  per request; a publish time in the past means now. Editing an approved or published announcement sends it back to
  draft (logged). The slug comes from the title, is unique including deleted rows and stays fixed once public. Only
  drafts can be deleted (soft). "Terbitkan sekarang" on a draft approves it too and goes through ResultPublisher.
  Result announcements carry only text and time; their audience is set on Hasil Seleksi. Public `/pengumuman`
  (ID/EN/AR, SSR) lists general and result announcements (a result announcement never names children); the menu
  and footer link exist only while one is visible. Public texts live in `PengumumanPublik` so staff texts never
  reach public pages.
- Results (package a2): only approved results can be attached to a result announcement (by the current filter or by
  picked children, recorded in `announcements.audience`); a result already showing is never moved to another
  announcement. Attaching to a visible announcement, or re-approving a draft still attached to one, publishes at
  once (the approve dialog warns with the count). Reopening ("Buka lagi", with a reason) detaches the result unless
  its announcement is already visible; then it stays attached but hidden until approved again. The status page's
  result area follows visibility (`Libraries\PublishedResult`), not the raw `registrations.result_status`; cards and
  `/kartu/<token>` never show results. Outcome codes cannot be changed or removed once in use.
Consequences: WhatsApp notices of a result (stage 14) hook into the publish step (`Services\ResultPublisher`).

## D-157 — WhatsApp provider: Fonnte (2026-12-17)
Status: accepted (user, 2026-12-17; answers interview round 2 Q5 and the stage 14 question of D-125)
Context: D-125 step 2 needs a provider; the school pays for it. Whether the school already has a Fonnte account,
a device (WhatsApp number) and a token is not known yet.
Decision:
- The school uses **Fonnte** (local WhatsApp gateway). The module stays provider-neutral (`WhatsAppDriver`
  interface); stage 14 ships a fake driver (tests, demo, e2e) and a Fonnte driver built against Fonnte's
  documented HTTP API: `POST https://api.fonnte.com/send` with the device token in the `Authorization` header,
  and Fonnte's status webhook. The Fonnte driver is tested with a mocked HTTP client only; no session calls the
  real API, and no token is ever written into the repository.
- Super Admin connects the provider in Pengaturan → Layanan WhatsApp (permission `sistem.modul`, which only
  Super Admin holds; `AuthGroups` unchanged): driver (none / uji coba / Fonnte), token, device number. The
  token is stored encrypted in `settings` (`Pesan.fonnteToken`, the Encryption service as Asisten keys) and only
  its last 4 characters ever reach the browser.
- The webhook address carries a random secret (`/pesan/webhook/fonnte/<secret>`, CSRF exempt); a call without
  the secret, or naming another device, is refused (403) and not stored. Accepted calls are logged raw in
  `notification_events` and move a message's status forward only (never back from read to sent).
- Without a provider (driver "none", or Fonnte without a usable token) nothing is queued for sending and the
  screens offer the ready-message buttons of D-125 step 1 / D-139.
Consequences: before wave 1 sending goes live, the owner or school creates the Fonnte account and device, enters
the token on the settings screen and pastes the webhook address into Fonnte's device settings.

## D-158 — WhatsApp sending module (Pesan) (2026-12-17)
Status: accepted (overhaul stage 14; refines D-125, D-126, D-153)
Decision:
- New module `Pesan` ("Pesan WhatsApp", requires Pendaftaran). Menu: Kirim Pesan and Riwayat Pesan (group
  Pengumuman, `pesan.kirim`), Templat Pesan (Pengaturan, `pesan.atur`), Layanan WhatsApp (Pengaturan,
  `sistem.modul`).
- Tables per schema 2.8 plus `notification_batches` (one row per send-out: template, audience as chosen, total,
  skipped, time, who) and, on `notifications`, `batch_id`, `driver`, `next_attempt_at`, `locked_at`,
  `delivered_at`, `read_at`. Templates carry `event` (`registration_received`, `result_published` or null for
  manual ones). Three starting templates are installed switched off ("Halo Bapak/Ibu", no religious greeting).
- Placeholders are a closed list (`Libraries\Placeholders`): nama, nomor, sekolah, kelas, gelombang,
  tahun_ajaran, tautan_cek, jadwal_tes, hasil. Income, occupation, interview, NIK/NISN and payment data are not
  in it (D-126); templates with any other `{…}` are refused, and rendering fills only listed keys.
- Queue: `dedupe_key` = sha256(template + registration + event; a manual send-out uses its batch id as the event)
  is unique, so a hook or a double click never queues twice. `pesan:kirim` claims due messages (`scheduled_at`
  and `next_attempt_at` passed), sends at most `Pesan.batchSize` with `Pesan.pauseSeconds` between them, retries
  retryable failures after 1, 5, 15 and 60 minutes up to `Pesan.maxAttempts`, and frees claims older than 10
  minutes. It runs every minute from `spmb-pesan@<env>.timer` (`spmb pesan <env>`) and hourly in `spmb tasks`.
- Hooks: "registration received" (event `registration_created`) and "result published"
  (`ResultPublisher::publishResults`) queue a message only when the module is on, a provider is connected and
  the event's template is active. Queuing runs after the registration or publication is saved and never throws
  into it (D-125).

## D-159 — Stage 14 details: templates, Fonnte statuses, webhook (2026-12-17)
Status: accepted (overhaul stage 14; refines D-157, D-158)
Decision:
- Templates: the code is an ASCII slug of the name (`pesan_umum`, `pesan_umum_2`, at most 40 characters, unique
  also against deleted rows) and never changes. One active template per automatic event: switching one on
  switches the other off (logged). A body, or switching on an old body, with a placeholder outside the list is
  refused with the names of the codes.
- Fonnte send: `state` is read before `status`. Refusals "disconnected device" and rate limits, HTTP 5xx/429,
  timeouts and unreadable answers are retried; "token invalid", "input invalid", "target invalid", "insufficient
  quota", other reasons and other 4xx answers are final. Saving Fonnte needs the device number; a token with
  spaces or over 200 characters is refused. The token is logged only as "[disembunyikan]".
- Webhook statuses: sent/terkirim/success → sent, delivered/received/diterima → delivered,
  read/dibaca/seen/played → read, failed/gagal/invalid/expired/error → failed; anything else is logged only.
  Statuses move forward only, with one exception: a failure reported after "sent" and before "delivered" marks
  the message failed, so staff can send it again; after delivered or read it is only logged. A body over 64 KB
  answers 413; a switched-off module answers 404 (its routes are not loaded).
- Sending (package a2): a send-out carries a one-time key, so a second POST of the same form shows the first
  send-out ("Pesan ini sudah dikirim tadi") and queues nothing. Each automatic event makes its own send-out (kind
  `event`, no user); an empty one is deleted. Picked children win over filters (up to 2000); cancelled
  registrations are left out unless the status filter asks for them, and hooks skip them. "Kirim ulang" works on
  failed messages only (back to queued, attempts 0); "Batalkan" works on a scheduled send-out still waiting and
  marks its queued messages failed with "Dibatalkan". Phone numbers show only their last 4 digits.
- `{jadwal_tes}` stays empty while the school hides test schedules from applicants (`Tes.scheduleVisible`, D-121).
- `results_published` fires only after the publication's transaction commits (`ResultPublisher::announce()`,
  called by `publish()`, `ResultAudience` and `ResultDecider` after their commit; `forget()` on rollback), so a
  database error while queuing can never roll back a publication (D-125).

## D-160 — Stage 15 choices for re-registration (2026-12-17)
Status: accepted (overhaul stage 15; refines D-127, D-130, D-156)
Context: Stage 15 builds re-registration (Daftar Ulang) with three sub-agents (D-114), in parallel with stage 14
(WhatsApp). Payments (stage 16) and equipment (stage 17) must plug into the same workspace later.
Decision:
- New module `DaftarUlang` ("Daftar Ulang dan Wawancara", requires Pendaftaran and Pengumuman), sidebar group
  "Daftar Ulang"; tables `reregistrations` (status mirrors `registrations.reregistration_status`) and
  `reregistration_documents` (paper originals, a row only once something is recorded).
- **Who may re-register** (`Libraries\Eligibility`, the one rule for lookup, workspace, lists and dashboard): a
  registration that is not cancelled or deleted, whose admission result has a placed outcome
  (`Pengumuman.placedOutcomes`) and is visible to the applicant (attached to a visible result announcement, D-156).
  Staff never re-register a child whose parents have not been told.
- Permissions per D-130: `daftar-ulang.proses` (lookup, workspace, originals, start/confirm/withdraw/cancel, notes;
  Admin Sekolah, Panitia), `daftar-ulang.view` (Data Daftar Ulang and its download; also Pimpinan),
  `daftar-ulang.setujui` (confirm despite open conditions, exempt the interview, reopen; Admin Sekolah only).
- Lookup by registration number (exact, case-insensitive) or the card QR (`/kartu/<token>` or the token; never
  NIK/NISN), with a plain reason for staff when a child cannot re-register yet.
- Statuses stay separate (D-127): re-registration, documents (`administration_status`: lengkap when every required
  type of Daftar Berkas has a received original; a returned original still counts; `ditutup` is never recomputed),
  interview, payment and equipment. Every change goes through `RegistrationStatus::change` (history) and the audit log.
- Flow: belum → dalam_proses (start, or the first original received) → sudah (confirm). Confirming with open
  conditions (missing originals + every tab's `blockers()`) needs `daftar-ulang.setujui` and a reason (stored as
  `exception_reason`). Withdraw (mengundurkan_diri) and cancel (batal) from belum/dalam_proses with a reason; reopen
  back to dalam_proses with a reason (setujui). Originals are read-only after a withdrawal or cancellation.
- Proof number `DU-<start year>-<NNNN>` from the locked counter row `proof:<academic_year_id>`; never reused, kept when
  reopened and confirmed again.
- **Workspace extension point**: core tabs Ringkasan and Berkas Asli; every other area is a class implementing
  `Libraries\WorkspaceTab` listed in `Config/WorkspaceTabs.php` (key, component, label, order, visible, status,
  props, blockers) with its React component in `Pages/workspace/registry.tsx`. Stage 15 ships the interview tab
  (order 30) and placeholders for payments (40) and equipment (50); stages 16 and 17 replace them. A tab's status and
  blockers show to everyone in the workspace, its props only when visible, so they carry no restricted data.
- The registration detail's "Daftar ulang" tab links to the workspace.
Consequences: stage 16 implements "sudah while instalments are open" (D-127 setting) as its tab's `blockers()`.
"Re-registration confirmed → WhatsApp message" is a follow-up for stage 14's sending module.

## D-161 — Stage 15 choices for the parent interview and income (2026-12-17)
Status: accepted (overhaul stage 15; refines D-126, D-130)
Decision:
- The interview is a tab of the workspace, sent only to users holding the per-user `wawancara.view` (read only) or
  `wawancara.edit`; no role has them, not even Super Admin (D-130). Its routes refuse users without them. Exempting
  the interview is `daftar-ulang.setujui` (it reveals no answers).
- Per guardian: occupation (list or "lainnya" text), education, income status (known, no_income, unknown,
  not_applicable), for "known" either a monthly amount (whole Rupiah) or a band, never both (browser sends only the
  chosen kind; `Services\IncomeRules` refuses both and clears values for other statuses), dependants (0–30); notes.
  A deceased guardian without answers starts as not_applicable; guardians with nothing filled get no row.
- Draft/resume: "Simpan draf" (belum → dalam_proses, started_at, interviewer) keeps whatever is filled; "Selesai"
  needs a status for every guardian and a value for "known", then locks the form; "Buka lagi" (edit, with a reason)
  returns to dalam_proses; the exception sets pengecualian_disetujui with a reason. Only eligible registrations.
- Privacy: the interview tables are not Auditable; the interview audit events carry only the marker `diubah` per
  changed field (all income columns folded into `income`), never values; registration history holds status changes
  only. Income, occupation, education and dependants never appear in exports, lists, the dashboard, the proof PDF,
  WhatsApp texts or props of users without the permission (leak test `DaftarUlangIncomeLeakTest`).
- Pengaturan → Wawancara (`pengaturan.pendaftaran`) keeps the occupation, education and income band lists: add,
  rename, order, switch off; delete only while unused.
- `interview_guardians.income_status` stays NOT NULL DEFAULT `unknown` (data move of stage 3): a draft saved before a
  status is chosen reads as "Tidak tahu".

## D-162 — Stage 15 choices for the proof, lists and dashboard (2026-12-17)
Status: accepted (overhaul stage 15; refines D-127)
Decision:
- Proof PDF (`daftar-ulang.proses`) only when re-registration is "sudah": school identity from settings, proof
  number, confirmation date, child (name, number, accepted class, wave, year, masked NISN), paper originals
  received/returned, the status of every workspace tab (`WorkspaceTabs::all()`, so payments and equipment appear
  when stages 16–17 land), officer, notes, exception reason, signature line; no interview answers. No-store.
- Data Daftar Ulang lists exactly the eligible children of a year: class = the accepted class, filters per wave,
  class and each status, search, counts per status for the whole year. The XLSX download (audited as
  `reregistrations_exported`) carries identity and statuses only: no economic data, notes or reasons.
- Dashboard card "Daftar ulang" for `daftar-ulang.view` or `.proses` (counts per status, interviews finished);
  the lookup link only with `.proses`.

## D-163 — Guides for the interviewer (2026-12-17)
Status: accepted (overhaul stage 15; refines D-097, D-130)
Decision: Guide roles in `Panduan/Config/Roles.php` may list `permissions`; a user holding any of them reads that
guide as their own. The new "Pewawancara" guide is read by users with `wawancara.view` or `wawancara.edit`. An
interviewer also needs a role that opens Daftar Ulang (`daftar-ulang.proses`, e.g. Panitia) to reach the tab.
Applicants get one section in their guide: after being accepted they come to school with the card and the original
documents.
