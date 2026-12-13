# Situs (public information pages)

Public pages for parents and students (FR-WEB-01 Persyaratan and Jadwal Gelombang,
FR-WEB-02 Indonesian slugs), the Tanya Jawab page (D-072) and the registration actions on
the home page. Requires the Pendaftaran module. Persyaratan and Jadwal read waves and
document types; Tanya Jawab has its own table and admin screen. The module also owns the
website extras edited under the sidebar group "Website": the news ticker ("Berita singkat"),
the home page popup and the footer's "Tautan" column, plus the social media icons in the footer.

## Routes

Public pages are React pages rendered on the server (stage 7, D-149) in Indonesian, English and Arabic (RTL).
Props come from `Services/PublicSite` (waves, registration banner, documents, questions, map, links); texts from
`Language/{id,en,ar}/SitusPublik.php`; each page sets its SEO head with `PublicProps::seo()`.

| URL | Page | Content |
| --- | --- | --- |
| `/` (`App\Controllers\Home`) | `Situs/Beranda` | Hero with the school intro, the registration banner (hidden when registration is closed) and the photo slides; "Cara mendaftar" steps; wave timeline; requirement and Tanya Jawab teasers (4 questions); map and contact. The news ticker and popup come from the public layout. |
| `/persyaratan` | `Situs/Persyaratan` | Active document types (required or optional, upload or paper, inside the form, due date per method, formats, size, sample file) while Berkas is on, then the registration steps. |
| `/jadwal` | `Situs/Jadwal` | Waves of the current year with status from `WaveResolver` (*Belum dibuka*, *Sedang dibuka*, *Ditutup*, *Selesai*), open and close times, quota, test dates (first to last test session of the wave), announcement and re-registration dates; "akan diinformasikan" while a date is not set or the test schedule is pending (D-121). |
| `/tanya-jawab` | `Situs/TanyaJawab` | Published questions by topic with a search box (filters while typing, in the browser), anchors `#<topic-slug>` and `#pertanyaan-<id>`, then the contact block. |

Descriptions longer than a few lines fold after hydration ("Selengkapnya"); without JavaScript everything shows.
The wave clock is the app clock (`Time::now()`), so the status and the test dates agree.

## Admin: Website → Tanya jawab

Permission `situs.kelola` (Admin Sekolah; Super Admin implicitly). Every change goes through
the audited `SiteQuestionModel` (audit subject `site_questions`, labels in `Config/Audit.php`).

| URL | Action |
| --- | --- |
| `GET /admin/tanya-jawab` | React page `Situs/Admin/TanyaJawab`: topic cards with their questions, badges *Tampil* / *Disembunyikan* / *Perlu dilengkapi*, empty state |
| `GET/POST /admin/tanya-jawab/tambah` | Add in a dialog (the GET opens the page with the dialog; `?topik=` and `?pertanyaan=` prefill it) |
| `GET/POST /admin/tanya-jawab/{id}/ubah` | Edit in a dialog |
| `POST /admin/tanya-jawab/urutkan` | `ids[]`: the new order of one topic's questions (all of them, nothing else) |
| `POST /admin/tanya-jawab/topik/urutkan` | `ids[]`: every topic name in the new order |
| `POST /admin/tanya-jawab/{id}/tampilkan` | `tampil=1\|0` show or hide |
| `POST /admin/tanya-jawab/{id}/hapus` | Soft delete |

Ordering (overhaul stage 10): the lists are put in order by dragging the handle, with the keyboard (Space,
arrows, Space) or the move buttons (`SortableList` kit). Each drop posts the whole new order to the list's
`urutkan` route; `Libraries/AdminPage::order()` accepts it only when the ids are exactly the list's current ids
(otherwise the page says the list has just changed and asks to reload), and the order is saved in one transaction (audited per changed row for
questions and news, one `settings_updated` for footer links). The older one-step `pindah` routes are gone.
The add/edit forms are dialogs; their optional English/Arabic fields (D-109) fold under "Terjemahan (tidak wajib)".

## Table `site_questions`

`topic` (80), `question` (200), `answer` (Markdown, max 5,000 characters), `sort_order`,
`is_published`, timestamps, soft delete. One `sort_order` runs through the list;
`normalise()` keeps a topic's questions together (topics are matched ignoring case and spaces)
and renumbers in steps of 10.

Answers are rendered by `Libraries/AnswerRenderer` with CommonMark (`html_input: strip`,
no unsafe links, like the guide pages). Links that start with `/` are rewritten with
`site_url()`. Placeholders: `{nama_sekolah}`, `{tahun_ajaran}`.

Text only the school can write is marked `[ISI SEKOLAH: ...]`
(`SiteQuestionModel::PLACEHOLDER`). Such a question cannot be published until the marker is
replaced; the admin list counts and badges them.

## Website extras

All admin pages need `situs.kelola`, carry breadcrumbs (Dasbor › Website › page) and are in the
sidebar group "Website" (`Config/Menu.php`, after Tanya jawab). Settings live in `Config\Situs`
(`setting('Situs.*')`); setting changes are logged as `settings_updated` with subject ids `News`,
`Popup` and `FooterLinks` (labels in `Config/Audit.php`).

Links typed by Admin Sekolah (news item, popup button, footer link) go through
`Libraries/SiteLink`: an internal path (`/jadwal`, `jadwal` becomes `/jadwal`, query and `#anchor`
allowed) or a full `http(s)://` address. `javascript:`, `data:`, `//host` and `..` are refused.
Internal paths are printed with `site_url()`; external links open in a new tab.

### Berita singkat (news ticker)

| URL | Action |
| --- | --- |
| `GET /admin/berita-singkat` | React page `Situs/Admin/BeritaSingkat`: switch and speed card, then the list with badges *Tampil* / *Disembunyikan* / *Belum waktunya* / *Sudah lewat* and the dates |
| `POST /admin/berita-singkat/pengaturan` | `enabled` (0/1) → `Situs.newsEnabled` (default off), `interval` 3–30 seconds → `Situs.newsInterval` (default 5) |
| `GET/POST /admin/berita-singkat/tambah` | Add in a dialog: `text` (max 160), `url` (optional), `starts_on` / `ends_on` (optional, inclusive), `is_active` |
| `GET/POST /admin/berita-singkat/{id}/ubah` | Edit in a dialog |
| `POST /admin/berita-singkat/urutkan` | `ids[]`: every item id in the new order |
| `POST /admin/berita-singkat/{id}/aktifkan` | `aktif=1\|0` |
| `POST /admin/berita-singkat/{id}/hapus` | Soft delete |

Table `site_news`: `text` (160), `url` (255, '' = no link), `starts_on`, `ends_on` (DATE, null = no
limit), `is_active`, `sort_order` (steps of 10, `normalise()`), timestamps, soft delete. Audited
through `SiteNewsModel` (subject `site_news`). `visible($today)` returns the active items whose dates
cover today (`Time::today()`), in order.

Front end: `resources/js/components/public/NewsTicker.tsx` in `PublicLayout` (the `site.news` prop) on every React
public page; the PHP panel `Views/panels/public_top.php` remains for PHP pages (error pages). Directly
under the sticky header on every public page. Nothing is rendered while the switch is off or no
item shows today. A slim bar with the megaphone icon and "Info" (icon only on phones), one item at a
time; `resources/js/berita.js` fades to the next item every `newsInterval` seconds, pauses while the
pointer or keyboard focus is inside the bar and while the tab is hidden, and has previous / pause-play /
next buttons (previous hidden on phones; no controls with one item). The list has
`aria-live="off"` while rotating and `polite` when paused, so screen readers only announce an item
the visitor asked for. With `prefers-reduced-motion` the bar does not rotate by itself and changes
without animation (the buttons still work). Items share one grid cell, so the bar keeps the height of
the longest item (no layout shift); on phones an item is cut after three lines. Without JavaScript
(`html.js` is set in `partials/head`) all items are listed.

### Popup beranda (home page popup)

| URL | Action |
| --- | --- |
| `GET /admin/popup` | React page `Situs/Admin/Popup`: one form (content, image/button/attachment, schedule) sent as multipart, with the current state (shows today / switched on but outside its dates / off) and a "Pratinjau" link to `/?popup=pratinjau` |
| `POST /admin/popup` | Saves the popup; every save raises `Situs.popupVersion` |
| `GET /popup/gambar` | The image (public while the popup shows today, always for `situs.kelola`) |
| `GET /popup/lampiran` | The attachment as a download with its original name (same rule) |

Settings: `popupEnabled` (default off), `popupTitle` (max 120, required while on), `popupText`
(max 3,000, rendered by `AnswerRenderer` with `keepLineBreaks`: Tanya Jawab Markdown where a single
line break stays a line break), `popupImage` (jpg/png/webp up to 2 MB, scaled to fit 1200 px),
`popupButtonLabel` + `popupButtonUrl` (both or neither), `popupAttachment` + `popupAttachmentName`
(pdf/doc/docx/xls/xlsx up to 5 MB; extension and real MIME type checked), `popupStartsOn` /
`popupEndsOn` (inclusive, '' = no limit), `popupFrequency` (`once` = until the popup is changed,
`daily`, `always` = every visit) and `popupVersion`. Files live in `writable/uploads/situs/` under
random names (`Libraries/PopupFiles`); replacing or removing one deletes the old file.

Front end: `resources/js/components/public/HomePopup.tsx` in `PublicLayout` (the `site.popup` prop, only on `/`); `Services/HomePopup::forPage()` decides whether there is anything to show (on, today
inside the dates, some content). A native `<dialog>` (title, scrollable body with image and text,
footer with Tutup, the attachment download and the button) opened by `resources/js/popup.js` 400 ms
after the page has loaded. `showModal()` keeps focus inside and Esc closes; the close buttons and a
click on the dimmed background close it too. On close (or a click on the button) the browser stores
`{"v": version, "d": "Y-m-d"}` in `localStorage["spmb-popup"]` (wrapped in try/catch): `once`
shows again only for a new version, `daily` on another day, `always` on every visit. The admin
preview always opens and stores nothing.

### Tautan bawah website (footer links, changes D-092)

| URL | Action |
| --- | --- |
| `GET /admin/tautan-footer` | React page `Situs/Admin/TautanFooter`: list by position, badges, "Kembalikan ke bawaan" while the list is customised |
| `GET/POST /admin/tautan-footer/tambah` | Add in a dialog: `label` (max 40), `url`, `active` (max 12 links) |
| `GET/POST /admin/tautan-footer/{n}/ubah` | Edit the link at position `n` (1-based) in a dialog |
| `POST /admin/tautan-footer/urutkan` | `ids[]`: every position in the new order |
| `POST /admin/tautan-footer/{n}/tampilkan` | `tampil=1\|0` |
| `POST /admin/tautan-footer/{n}/hapus` | Remove |
| `POST /admin/tautan-footer/kembalikan` | Back to the default list |

Stored as JSON in `Situs.footerLinks` (`[{"label", "url", "active"}]`); '' means the default list
Cek Status, Tanya Jawab, Panduan (`Libraries/FooterLinks`). The first change saves the whole list.
`FooterLinks::visible($nav)` prints active links whose page exists: external links always; internal
ones when the page is in the website menu, or a route answers it that does not belong to a
switched-off module (the routes of switched-off modules are collected separately because the
framework's route discovery loads every module's `Config/Routes.php`). Tanya Jawab stays hidden while
no question is published, as before. Without any visible link the "Tautan" column is not shown.
The admin list marks an active link whose page is not available right now with *Belum tampil*
(`FooterLinks::available()`).

### Footer social icons and slots

Under the school logo, name and slogan, the footer shows round icon buttons (44 px, `aria-label`
with the network name) for the links filled in Identitas Sekolah: Instagram, Facebook, YouTube,
TikTok (http/https only) and WhatsApp (`wa.me`), from `school_social_links()`. The slot
`module_panels('public_footer')` sits above the copyright line in small text (the Analitik module
fills it with a visitor summary). The copyright line and "Developed by : Mr. F" are unchanged.

## Languages (D-109)

Every public page of the module also answers at `/en/…` and `/ar/…` (see [../i18n.md](../i18n.md)). Strings:
`Language/{id,en,ar}/Situs.php` (en/ar hold only the public keys; staff keys fall back to Indonesian). The
menu labels in `Config/PublicMenu.php` come from `Situs.nav*`. School texts have optional translations:
`site_questions.topic_en/_ar`, `question_en/_ar`, `answer_en/_ar`, `site_news.text_en/_ar` (migration
`AddTranslationsToSiteContent`), the popup settings `Situs.popupTitle_en/_ar`, `popupText_en/_ar`,
`popupButtonLabel_en/_ar`, and `label_en`/`label_ar` in each `Situs.footerLinks` item
(`FooterLinks::label()`; default links keep the built-in translation while their Indonesian text is
unchanged). The admin forms show them in the fold "Terjemahan (tidak wajib)". Question anchors and topic
slugs follow the Indonesian topic, so links to a topic work in every language; the topic's translation is
typed per question and the first one filled in is used.

## Starter questions (client pack)

`php spark spmb:branding <pack>` also loads `tanya-jawab.json` from the pack folder or its
parent (e.g. `clients/smp-nu-al-maruf-kudus/tanya-jawab.json` next to `branding/`), only while
the installation has no questions (deleted ones count, so the school's edits are never
overwritten). Format: `{"questions": [{"topic", "question", "answer", "published"?}]}`.
Questions with `[ISI SEKOLAH` are stored hidden.

## WaveSchedule

`Modules\Situs\Services\WaveSchedule` (dates inclusive, today from `Time::today()` in the
app timezone):

- `forYear(?string $year = null, ?string $today = null)` — active waves with `state`.
- `current()`, `next()` — the open / next upcoming wave.
- `onlineOpen()` — `Pendaftaran.onlineOpen` and a wave covers today.
- `banner()` — `open`, `offline` (wave running, online form switched off: come to the
  school), `upcoming` or `closed`, with the Indonesian text.

## Tests

`tests/feature/SitusTest.php`, `tests/feature/HomeTest.php`, `tests/feature/SitusTanyaJawabTest.php` (Inertia
component and props), `tests/feature/SitusWebsiteTest.php` (ticker, popup, footer links and social icons as `site`
props, permissions); Vitest next to the pages (`Pages/*.test.tsx`, `situs/logic.test.ts`, `situs/ssr.test.tsx`);
`tests/e2e/situs.e2e.test.mjs` (every public page server-rendered in three languages, no-JS reading and clean
hydration at 390 and 1280 px).
