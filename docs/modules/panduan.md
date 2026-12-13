# Module: Panduan

Indonesian guide pages per role. Core module. Staff guides live inside the dashboard (D-097).

| Route | Purpose |
| --- | --- |
| `GET /panduan` | Public guides (without a Shield group). With one public guide (today) it redirects to that guide. |
| `GET /panduan/{peran}` | Public guide for one audience (`calon-murid`): React page `Panduan/Show` (SSR, three languages) with table of contents, in-page search and the other guides. A staff slug redirects (301) to `/admin/panduan/{peran}`. |
| `GET /admin/panduan` | React page `Panduan/Admin/Index` (overhaul stage 10): the guides of the user's own roles first, then (Super Admin) every other staff guide, each with its sections as plain text so the page searches across all of them and links to `<guide>#<section>`; staff guides of other roles listed without a link (`locked`); the public guide. No redirect any more, also with one guide. |
| `GET /admin/panduan/{peran}` | React page `Panduan/Admin/Show`: the staff guide with contents and in-page search, plus links to the other guides the user may read. Own roles only (Super Admin: every staff guide); another role's guide is 404. |

Roles and slugs: `Config/Roles.php` (`calon-murid`, `admin-sekolah`, `panitia`, `pimpinan`, `bendahara`,
`petugas-tes`, `petugas-perlengkapan`, `super-admin`; D-063, D-130), each with a Hugeicons `icon`; `group`
`null` means public. Old slugs (`panitia-pendaftaran`, `petugas-daftar-ulang`, `petugas-seragam` →
`panitia`, `kepala-sekolah` → `admin-sekolah`) redirect with 301 to the dashboard address.
`Modules\Panduan\Libraries\GuideBuilder` concatenates `Guide/<slug>.md` and then `Guide/<slug>/*.md`
(file name order) from every enabled module (Panduan first, then by module name); staff guides also get `Guide/semua-petugas.md`, the Super Admin
guide also gets `admin-sekolah.md`. Markdown is rendered with league/commonmark (raw HTML stripped);
placeholders `{nama_sekolah}`, `{url_masuk}`, `{url_situs}` are replaced. `## ` headings form the table
of contents; blockquotes render as tip boxes. Public guides are React pages (`Pages/Index.tsx`, `Pages/Show.tsx`,
stage 7): `GuideBuilder::sections()` splits the rendered HTML at the `<h2 id>` headings into `{id, title, html}`,
the page searches those sections in the browser (`lib/page-search.ts`, `PageSearch`) and marks the active heading
in the contents while scrolling; `help` gives the committee's WhatsApp. The guide body (contents, search, sections)
is `Pages/panduan/GuideReader.tsx`, shared by the public `Show` and the dashboard `Admin/Show`; the PHP views are
gone. The painted cover image is no longer shown (isometric art comes later, D-135/D-141).

Guides for the D-130 roles: `Panduan/Guide/{pimpinan,bendahara,petugas-tes,petugas-perlengkapan}.md` (what the
role can do, Dasbor), `Pendaftaran/Guide/{pimpinan,bendahara}.md` (Data Pendaftar, read only),
`Statistik/Guide/pimpinan.md`, `Analitik/Guide/pimpinan.md` and `Tes/Guide/petugas-tes.md` (attendance). Bendahara
and Petugas Perlengkapan say that their payment and equipment pages come later (no dates); update those guides when
the pages ship. Writing rules: `.claude/skills/spmb-copy`.
