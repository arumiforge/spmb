# Module Pengumuman (announcements and admission results)

"Pengumuman dan Hasil Seleksi", built in overhaul stage 13 (D-124, D-156). Requires Pendaftaran. Sidebar group
"Pengumuman"; settings under Pengaturan → Hasil Seleksi.

## Tables

| Table | Purpose |
| --- | --- |
| `announcements` | Per academic year and optional wave: kind `general` or `result`, title/body in ID (EN/AR optional), slug, audience JSON (result kind), status, approver, publish time, soft delete |
| `admission_results` | One per registration: outcome code (settings), class placed in, note, status, announcement it is attached to, publish time copied from it, who decided/approved |

Status labels: `Status.announcement.*` (Draf · Terjadwal · Tayang) and `Status.admission.*` (Draf · Disetujui ·
Diumumkan); `registrations.result_status` (`none` / `published`) is kept in step by the publisher.

## Visibility (the one rule)

An announcement is visible when it is approved or published **and** `publish_at` has passed
(`AnnouncementModel::visible()` / `isVisible()`, checked per request). An applicant sees a result only through
`AdmissionResultModel::visibleForRegistration()`: the result is approved or published and attached to a visible
announcement of kind `result`. The hourly `php spark pengumuman:terbitkan` (in `spmb tasks`, `Services\ResultPublisher`)
only marks due announcements and their approved results published; nothing waits for it.

## Pages and permissions

| Route | Page | Permission |
| --- | --- | --- |
| `admin/pengumuman`, `tambah`, `<id>`, `<id>/ubah`, `<id>/hapus` | list, write/edit, detail with preview, delete a draft | `pengumuman.kelola` |
| `admin/pengumuman/<id>/setujui`, `kembalikan`, `terbitkan` | approve with a publish time, back to draft with a reason, publish now | `pengumuman.setujui` |
| `pengumuman`, `pengumuman/<slug>` (+ `/en`, `/ar`) | public list (10 a page, `?halaman=`) and detail, SSR | public, visible only |
| `admin/hasil-seleksi` | results of the current year with filters and Tes score summary | `pengumuman.kelola` |
| `admin/hasil-seleksi/tetapkan` | decide one or many (outcome, class, note) as draft | `pengumuman.kelola` |
| `admin/hasil-seleksi/setujui`, `buka`, `masukkan` | approve, reopen with a reason, attach approved results to a result announcement | `pengumuman.setujui` |
| `admin/pengaturan/hasil-seleksi` | outcomes, outcomes that need a class, note under every result | `pengumuman.setujui` |

Admin Sekolah and Super Admin have both permissions (D-130); Panitia has neither.

## Code

- Announcements: `Controllers/Pengumuman*.php`, `Controllers/Publik/Pengumuman.php`, `Services/AnnouncementService`
  (workflow + audit), `Services/AnnouncementPresenter` (labels, dates, excerpts), `Config/PublicMenu.php` (menu link
  while one is visible; the footer follows, `Situs\Libraries\FooterLinks`), language `Pengumuman` (staff, ID only) and
  `PengumumanPublik` (ID/EN/AR).
- Results: `Controllers/HasilSeleksi*.php`, `Controllers/PengaturanHasil.php`, `Services/ResultQuery` (list, filters,
  counts), `Services/ResultDecider` (decide, approve, reopen; locked rows skipped), `Services/ResultAudience` (attach by
  filter or by picked children), `Libraries/PublishedResult` (status page), language `HasilSeleksi`.
- Status page: `Pendaftaran\Controllers\CekStatus` passes `result` and fills the result area;
  `Pages/cek-status/Result.tsx`.
- Audit events: `announcement_approved`, `announcement_returned`, `announcement_published`, `result_decided`,
  `result_approved`, `result_returned`, `result_attached`, `result_published` (labels in `Config/Audit.php`).
- Demo: `DemoAnnouncementSeeder` (2 published, 1 scheduled, 1 draft) and `DemoResultSeeder` (published result
  announcement "Hasil Seleksi Gelombang 1" with 4 published and 4 draft results).

## Tests

`tests/feature/Pengumuman/` (admin workflow, public pages, results, settings, the publish command),
`tests/feature/CekStatusHasilTest.php` (no leak on `/cek-status/data`, private link, card PDF, `/kartu/<token>`),
Vitest next to each page, Playwright `pengumuman.e2e.test.mjs` and `hasil-seleksi.e2e.test.mjs`.

## Later

The registration detail does not show the result yet; WhatsApp notices of a published result come with stage 14
(hook into `ResultPublisher`).
