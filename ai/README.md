# Visual assets (Codex briefs)

Every illustration, pattern, divider, special button and animation in SPMB is made by **Codex** from the
briefs in this folder (D-073). Claude writes the briefs, reviews what Codex delivers and installs it in
the app. Codex reads everything here directly in the repository.

| File | For |
| --- | --- |
| [CODEX.md](CODEX.md) | Codex's instructions: scope, git rules, where files go, how to check and deliver |
| [style-guide.md](style-guide.md) | The identity (santri, Islamic, NU, Indonesian, Bhinneka), respect rules, the 3D isometric look (D-135), faceless figures, `--art-*` colour tokens, SVG format and budgets |
| [prompts/](prompts/) | One brief per asset; templates `_template-iso.md` (isometric SVG, briefs 100+), `_template-svg.md` (SVG/CSS kit), `_template.md` (painting, legacy) |
| [generated/](generated/README.md) | Codex's deliveries: masters, `install/` (ready to install), `demo/` (preview page) |
| [tools/check_assets.py](tools/check_assets.py) | Checks delivered files against their briefs (`python3 ai/tools/check_assets.py [IDs]`) |
| `output/` | Git-ignored scratch folder |

## Workflow

1. **Brief** — Claude adds `prompts/<NNN>-<name>.md` from a template (skill `spmb-ai-image`) and a row
   below with status `open`.
2. **Codex makes it** — the user starts Codex with the starter prompt below. Codex follows
   [CODEX.md](CODEX.md), makes one batch, runs the checker and opens **one pull request** from
   `art/codex-<date>-<batch>` into `react` (the overhaul integration branch, D-132; `main` again after the
   switch) that only touches `ai/generated/` and the status lines. It never merges.
3. **Claude installs it** — Claude reviews every file, asks for fixes in the pull request, copies the
   approved files from `ai/generated/install/` (isometric SVGs from `install/img/iso/<group>/` into
   `resources/img/iso/<group>/`) into `public/assets/img/` (WebP), `resources/img/` (SVG originals;
   the build minifies them into `public/assets/img/`, D-086) and `resources/css/visual/`,
   wires them into the views with the Indonesian alt text, and sets the status to `done`.

Statuses: `open` (or `requested` for the SVG kit) → `generated` (delivered by Codex) → `done` (installed in the app);
`superseded` means kept for history only.

## Codex starter prompt

```
Work in the GitHub repository arumiforge/spmb, starting from the latest react branch (the overhaul integration branch). Read ai/CODEX.md and follow it exactly; it points you to ai/style-guide.md and the briefs in ai/prompts/. Your only job is to make the visual assets of ONE batch from the queue in ai/README.md (rows with status "open" or "requested"; take the first batch, in the delivery order written under "Queue", that is not done yet), check them with python3 ai/tools/check_assets.py, and deliver them only in ai/generated/ (plus the status lines) on a new branch art/codex-<YYYYMMDD>-<batch>, with one pull request into react. Commit as Arumi Studios <arumiforge@gmail.com>. Do not change anything else, do not merge, and add no AI attribution anywhere. Respect the rules for religious elements in section 2 of the style guide above everything else.
```

## Queue

Isometric art (D-135) replaces every painting. Batches are delivered in this order: `iso-ikon` (small, sets
the palette and the look) → `iso-beranda` (home scenes and form steps) → `iso-halaman` → `iso-status` →
`iso-kosong-1` → `iso-kosong-2` → `iso-asisten` → `iso-modul`. All SVG; no image generator needed (style
guide §6). Statuses: `open` → `generated` (delivered by Codex) → `done` (installed in the app).

| ID | Brief | Batch | Kind | Used on | Replaces | Status |
| --- | --- | --- | --- | --- | --- | --- |
| 100 | [beranda-gerbang](prompts/100-beranda-gerbang.md) | iso-beranda | iso SVG (hero) | school gate and courtyard | 001, 019 | open |
| 101 | [beranda-kelas](prompts/101-beranda-kelas.md) | iso-beranda | iso SVG (hero) | classroom | 050 | open |
| 102 | [beranda-halaqah](prompts/102-beranda-halaqah.md) | iso-beranda | iso SVG (hero) | Qur'an study circle | 020 | open |
| 103 | [beranda-meja-pendaftaran](prompts/103-beranda-meja-pendaftaran.md) | iso-beranda | iso SVG (hero) | family at the registration desk | 021, 051 | open |
| 104 | [beranda-asrama](prompts/104-beranda-asrama.md) | iso-beranda | iso SVG (hero) | boarding house and mosque (Tahfidz) | — | open |
| 105 | [langkah-kelas](prompts/105-langkah-kelas.md) | iso-beranda | iso SVG (step) | step 1: choose the class | 046, 072 | open |
| 106 | [langkah-identitas](prompts/106-langkah-identitas.md) | iso-beranda | iso SVG (step) | step 2: the student's identity | 047 | open |
| 107 | [langkah-sekolah](prompts/107-langkah-sekolah.md) | iso-beranda | iso SVG (step) | step 3: the origin school | — | open |
| 108 | [langkah-orang-tua](prompts/108-langkah-orang-tua.md) | iso-beranda | iso SVG (step) | step 4: parents and guardian | — | open |
| 109 | [langkah-berkas](prompts/109-langkah-berkas.md) | iso-beranda | iso SVG (step) | step 5: documents and confirmation | 046, 048 | open |
| 110 | [daftar](prompts/110-daftar.md) | iso-halaman | iso SVG (page) | registering online | 002 | open |
| 111 | [masuk](prompts/111-masuk.md) | iso-halaman | iso SVG (page) | staff sign-in | 003 | open |
| 112 | [sukses](prompts/112-sukses.md) | iso-halaman | iso SVG (page) | registration success | 006 | open |
| 113 | [panduan-calon-murid](prompts/113-panduan-calon-murid.md) | iso-halaman | iso SVG (page) | guide cover for applicants | 012 | open |
| 114 | [panduan-petugas](prompts/114-panduan-petugas.md) | iso-halaman | iso SVG (page) | guide cover for staff | 011 | open |
| 115 | [persyaratan](prompts/115-persyaratan.md) | iso-halaman | iso SVG (page) | requirements | 022 | open |
| 116 | [jadwal](prompts/116-jadwal.md) | iso-halaman | iso SVG (page) | schedule | 023 | open |
| 117 | [tanya-jawab](prompts/117-tanya-jawab.md) | iso-halaman | iso SVG (page) | questions and answers | 024 | open |
| 118 | [cek-status](prompts/118-cek-status.md) | iso-halaman | iso SVG (page) | check status | 025 | open |
| 119 | [kartu](prompts/119-kartu.md) | iso-halaman | iso SVG (page) | registration card | 026 | open |
| 120 | [tes](prompts/120-tes.md) | iso-halaman | iso SVG (page) | test day | 027 | open |
| 121 | [bagikan-umum](prompts/121-bagikan-umum.md) | iso-halaman | iso SVG (share) | share image (link previews) | 035 | open |
| 122 | [ikon-persyaratan](prompts/122-ikon-persyaratan.md) | iso-ikon | iso SVG (icon) | feature icon: Persyaratan (what to prepare) | 036 | generated |
| 123 | [ikon-jadwal](prompts/123-ikon-jadwal.md) | iso-ikon | iso SVG (icon) | feature icon: Jadwal (registration dates) | 037 | generated |
| 124 | [ikon-cek-status](prompts/124-ikon-cek-status.md) | iso-ikon | iso SVG (icon) | feature icon: Cek status | 038 | generated |
| 125 | [ikon-tanya-jawab](prompts/125-ikon-tanya-jawab.md) | iso-ikon | iso SVG (icon) | feature icon: Tanya jawab (FAQ) | 039 | generated |
| 126 | [ikon-panduan](prompts/126-ikon-panduan.md) | iso-ikon | iso SVG (icon) | feature icon: Panduan (guide) | 040 | generated |
| 127 | [ikon-daftar](prompts/127-ikon-daftar.md) | iso-ikon | iso SVG (icon) | feature icon: Daftar (register now) | 041 | generated |
| 128 | [ikon-alamat](prompts/128-ikon-alamat.md) | iso-ikon | iso SVG (icon) | feature icon: Alamat (address) | 042 | generated |
| 129 | [ikon-telepon](prompts/129-ikon-telepon.md) | iso-ikon | iso SVG (icon) | feature icon: Telepon (call) | 043 | generated |
| 130 | [ikon-pesan](prompts/130-ikon-pesan.md) | iso-ikon | iso SVG (icon) | feature icon: Pesan / WhatsApp (send a message) | 044 | generated |
| 131 | [ikon-email](prompts/131-ikon-email.md) | iso-ikon | iso SVG (icon) | feature icon: Email | 045 | generated |
| 132 | [tidak-ditemukan](prompts/132-tidak-ditemukan.md) | iso-status | iso SVG (state) | 404 "Halaman tidak ditemukan" | 007 | open |
| 133 | [gangguan-sistem](prompts/133-gangguan-sistem.md) | iso-status | iso SVG (state) | 500 "Ada gangguan di sistem" | 008 | open |
| 134 | [akses-ditolak](prompts/134-akses-ditolak.md) | iso-status | iso SVG (state) | 403 no permission | 028 | open |
| 135 | [sesi-berakhir](prompts/135-sesi-berakhir.md) | iso-status | iso SVG (state) | session expired | 029 | open |
| 136 | [pendaftaran-ditutup](prompts/136-pendaftaran-ditutup.md) | iso-status | iso SVG (state) | registration not open | 030 | open |
| 137 | [pemeliharaan](prompts/137-pemeliharaan.md) | iso-status | iso SVG (state) | maintenance (503) | 031 | open |
| 138 | [tanpa-koneksi](prompts/138-tanpa-koneksi.md) | iso-status | iso SVG (state) | offline | 034 | open |
| 139 | [kartu-cari](prompts/139-kartu-cari.md) | iso-status | iso SVG (state) | card lookup: nothing checked yet | 068 | open |
| 140 | [kartu-tidak-ditemukan](prompts/140-kartu-tidak-ditemukan.md) | iso-status | iso SVG (state) | card lookup: not found | 069 | open |
| 141 | [kosong-data](prompts/141-kosong-data.md) | iso-kosong-1 | iso SVG (empty) | empty state: no data yet (generic list) | 004 | open |
| 142 | [kosong-pencarian](prompts/142-kosong-pencarian.md) | iso-kosong-1 | iso SVG (empty) | empty state: no search results | 005 | open |
| 143 | [kosong-riwayat](prompts/143-kosong-riwayat.md) | iso-kosong-1 | iso SVG (empty) | empty state: no change history yet | 009 | open |
| 144 | [kosong-fitur](prompts/144-kosong-fitur.md) | iso-kosong-1 | iso SVG (empty) | empty state: no extra features | 010 | open |
| 145 | [kosong-jadwal](prompts/145-kosong-jadwal.md) | iso-kosong-1 | iso SVG (empty) | empty state: no test schedule yet | 032 | open |
| 146 | [kosong-berkas](prompts/146-kosong-berkas.md) | iso-kosong-1 | iso SVG (empty) | empty state: no documents uploaded | 033 | open |
| 147 | [kosong-jenis-berkas](prompts/147-kosong-jenis-berkas.md) | iso-kosong-1 | iso SVG (empty) | empty state: no document types | 052 | open |
| 148 | [kosong-antrean-berkas](prompts/148-kosong-antrean-berkas.md) | iso-kosong-1 | iso SVG (empty) | empty state: document queue all checked | 053 | open |
| 149 | [kosong-sekolah-asal](prompts/149-kosong-sekolah-asal.md) | iso-kosong-1 | iso SVG (empty) | empty state: no origin schools | 054 | open |
| 150 | [kosong-sekolah-lain](prompts/150-kosong-sekolah-lain.md) | iso-kosong-1 | iso SVG (empty) | empty state: every school matched | 055 | open |
| 151 | [kosong-penjadwalan](prompts/151-kosong-penjadwalan.md) | iso-kosong-1 | iso SVG (empty) | empty state: nobody left to schedule | 056 | open |
| 152 | [kosong-riwayat-jadwal](prompts/152-kosong-riwayat-jadwal.md) | iso-kosong-1 | iso SVG (empty) | empty state: no schedule changes | 057 | open |
| 153 | [kosong-sesi](prompts/153-kosong-sesi.md) | iso-kosong-1 | iso SVG (empty) | empty state: no test sessions | 058 | open |
| 154 | [kosong-ruang](prompts/154-kosong-ruang.md) | iso-kosong-1 | iso SVG (empty) | empty state: no test rooms | 059 | open |
| 155 | [kosong-peserta](prompts/155-kosong-peserta.md) | iso-kosong-1 | iso SVG (empty) | empty state: no test participants | 060 | open |
| 156 | [kosong-peserta-sesi](prompts/156-kosong-peserta-sesi.md) | iso-kosong-2 | iso SVG (empty) | empty state: session without participants | 061 | open |
| 157 | [kosong-sesi-hari-ini](prompts/157-kosong-sesi-hari-ini.md) | iso-kosong-2 | iso SVG (empty) | empty state: no session on the chosen day | 062 | open |
| 158 | [kosong-gelombang](prompts/158-kosong-gelombang.md) | iso-kosong-2 | iso SVG (empty) | empty state: no registration waves | 063 | open |
| 159 | [kosong-pendaftar](prompts/159-kosong-pendaftar.md) | iso-kosong-2 | iso SVG (empty) | empty state: no applicants | 064 | open |
| 160 | [kosong-tanya-jawab](prompts/160-kosong-tanya-jawab.md) | iso-kosong-2 | iso SVG (empty) | empty state: no Q&A published | 065 | open |
| 161 | [kosong-jadwal-pendaftaran](prompts/161-kosong-jadwal-pendaftaran.md) | iso-kosong-2 | iso SVG (empty) | empty state: schedule not announced | 066 | open |
| 162 | [kosong-persyaratan](prompts/162-kosong-persyaratan.md) | iso-kosong-2 | iso SVG (empty) | empty state: requirements not published | 067 | open |
| 163 | [kosong-pengguna](prompts/163-kosong-pengguna.md) | iso-kosong-2 | iso SVG (empty) | empty state: no matching users | 070 | open |
| 164 | [kosong-dasbor](prompts/164-kosong-dasbor.md) | iso-kosong-2 | iso SVG (empty) | empty state: no dashboard summary yet | 071 | open |
| 165 | [kosong-berita](prompts/165-kosong-berita.md) | iso-kosong-2 | iso SVG (empty) | empty state: no news items | 076 | open |
| 166 | [kosong-tautan](prompts/166-kosong-tautan.md) | iso-kosong-2 | iso SVG (empty) | empty state: no footer links | 077 | open |
| 167 | [kosong-pengunjung](prompts/167-kosong-pengunjung.md) | iso-kosong-2 | iso SVG (empty) | empty state: no visitors yet | 078 | open |
| 168 | [kosong-statistik](prompts/168-kosong-statistik.md) | iso-kosong-2 | iso SVG (empty) | empty state: no statistics | 079 | open |
| 169 | [kosong-tahun-ajaran](prompts/169-kosong-tahun-ajaran.md) | iso-kosong-2 | iso SVG (empty) | empty state: no academic years | — | open |
| 170 | [kosong-pernyataan](prompts/170-kosong-pernyataan.md) | iso-kosong-2 | iso SVG (empty) | empty state: no class statements | — | open |
| 171 | [asisten-pelita](prompts/171-asisten-pelita.md) | iso-asisten | iso SVG (icon) | Asisten avatar (generic) | 073 | open |
| 172 | [asisten-pelita-kudus](prompts/172-asisten-pelita-kudus.md) | iso-asisten | iso SVG (icon) | Asisten avatar (client pack, Kudus) | 074 | open |
| 173 | [chat-batas](prompts/173-chat-batas.md) | iso-asisten | iso SVG (state) | chat limit reached | 075 | open |
| 174 | [modul-pengumuman](prompts/174-modul-pengumuman.md) | iso-modul | iso SVG (module) | announcements (Pengumuman, D-124, stage 13) | — | open |
| 175 | [modul-hasil-seleksi](prompts/175-modul-hasil-seleksi.md) | iso-modul | iso SVG (module) | admission results (Hasil seleksi, D-124, stage 13) | — | open |
| 176 | [modul-nilai](prompts/176-modul-nilai.md) | iso-modul | iso SVG (module) | scores (Nilai tes, D-123, stage 12) | — | open |
| 177 | [modul-antrean-pesan](prompts/177-modul-antrean-pesan.md) | iso-modul | iso SVG (module) | WhatsApp queue (Notifikasi, D-125, stage 14) | — | open |
| 178 | [modul-daftar-ulang](prompts/178-modul-daftar-ulang.md) | iso-modul | iso SVG (module) | re-registration (Daftar ulang, D-126, stage 15) | — | open |
| 179 | [modul-wawancara](prompts/179-modul-wawancara.md) | iso-modul | iso SVG (module) | interview (Wawancara, D-127, stage 15) | — | open |
| 180 | [modul-pembayaran](prompts/180-modul-pembayaran.md) | iso-modul | iso SVG (module) | payments (Pembayaran, D-128, stage 16) | — | open |
| 181 | [modul-kuitansi](prompts/181-modul-kuitansi.md) | iso-modul | iso SVG (module) | receipts (Kuitansi, D-128, stage 16) | — | open |
| 182 | [modul-perlengkapan](prompts/182-modul-perlengkapan.md) | iso-modul | iso SVG (module) | equipment (Perlengkapan, D-129, stage 17) | — | open |
| 183 | [modul-stok](prompts/183-modul-stok.md) | iso-modul | iso SVG (module) | stock (Stok, D-129, stage 17) | — | open |
| 184 | [modul-laporan](prompts/184-modul-laporan.md) | iso-modul | iso SVG (module) | reports (Laporan, stage 18) | — | open |
| 185 | [modul-kelas](prompts/185-modul-kelas.md) | iso-modul | iso SVG (module) | classes (Jenis kelas, D-115, stage 4) | — | open |

Kept SVG kit (reviewed against the isometric style, style guide §13; redrawn only if they clash):

| ID | Brief | Batch | Kind | Used on | Status |
| --- | --- | --- | --- | --- | --- |
| 015 | [pola](prompts/015-pola.md) | svg-kit | SVG + CSS | Tileable patterns: kawung, khatam, anyaman, ceplok daun | done, review |
| 016 | [pemisah](prompts/016-pemisah.md) | svg-kit | SVG + CSS | Full-width section dividers | done, review |
| 017 | [tombol-daftar](prompts/017-tombol-daftar.md) | svg-kit | SVG + CSS | Special "Daftar sekarang" button | done, review |
| 018 | [memuat](prompts/018-memuat.md) | svg-kit | SVG + CSS | Loading animation | done, review |
| 049 | [tombol-seni](prompts/049-tombol-seni.md) | tombol-seni | SVG + CSS | Art buttons `.tombol-seni` | requested, review |
| 013 | [aksen-hijau](prompts/013-aksen-hijau.md) | — | image edit | Green-accent copies of paintings | on hold (paintings superseded) |
| 014 | [varian-gelap](prompts/014-varian-gelap.md) | — | image edit | Dark copies of paintings | on hold (paintings superseded) |

Superseded (D-135, kept for history, never made again): the painted briefs **001–012, 019–048, 050–079**
(status `superseded`; each brief names its isometric replacement). Their installed WebP files stay in the app
until the stage that installs the replacement removes them; no page mixes paintings with isometric art.

Notes

- Every isometric asset is one SVG for light and dark, recoloured by the `--art-*` tokens (brand scale from the
  school colour, white label); no `-hijau` or `-dark` copies (style guide §5).
- Codex delivers to `ai/generated/install/img/iso/<group>/`; Claude installs to `resources/img/iso/<group>/`
  and shows them with the `Art` component (`resources/js/components/spmb/Art.tsx`) or the `EmptyState` kit.
- 121 (share image) also ships `img/share/bagikan-umum-iso.png` and `.webp` (1200 × 630).
- 172 is client-specific: the coordinator installs it into `clients/smp-nu-al-maruf-kudus/branding/`.
- 169 and 170 are empty states of new settings lists (academic years, class statements); 174–185 are the
  new-module art, each used as that module's empty state and on its guide page.
- Every empty state (141–170) and state (132–140) shows its own scene; no two may look alike.
