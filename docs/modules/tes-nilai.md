# Tes package: scores (nilai)

Test scores per academic year (D-123), built in overhaul stage 12 (D-155). Part of the Tes module; the sidebar group
is "Nilai". The test never decides admission by itself; admission results are stage 13 (D-124).

## Tables

| Table | Purpose |
| --- | --- |
| `test_components` | Components per year: code, name, kind `score` (min/max, optional weight) or `grade` (options), order, active |
| `test_results` | One row per registration and component: score or grade, note, status, version, who entered/approved, roster session |
| `test_result_versions` | Insert-only copy of every version (value, status, note, reopen reason, who) |
| `test_summaries` | Per registration: total, weighted total, committee note (`recommendation`), status, published_at |

Status (`lang('Status.score.*')`, tones `statusTones.score`): `draft` Draf · `approved` Disetujui · `published`
Diumumkan. The summary takes the least advanced active component (no result counts as draft).

## Flow

1. Admin Sekolah sets the components (Pengaturan → Komponen Nilai). Used components keep their kind and limits.
2. Petugas Tes, Panitia or Admin Sekolah open Isi Nilai, pick a session and type the values of the children recorded
   present or finished; "Simpan draf" saves only changed values (`Services\ScoreEntry::saveDrafts`).
3. Admin Sekolah opens Persetujuan Nilai: "Setujui" complete rows, then "Umumkan" approved rows
   (`Services\ScoreApproval`); "Buka lagi" with a reason sends a score back to draft. A committee note per child.
4. Parents see the announced scores on `/cek-status/data` (test area) once every active component of the child is
   announced (`Libraries\PublishedScores`).

Every change raises `version`, writes a `test_result_versions` row and one audit event per child (`score_entered`,
`score_approved`, `score_published`, `score_reopened`), then `Services\ScoreSummary::recomputeMany()`.

## Pages

| Page | Component | Permission |
| --- | --- | --- |
| `/admin/pengaturan/nilai[?tahun=<id>]` (POST `tambah`, `urutkan`, `{id}/ubah`, `{id}/aktif`, `{id}/hapus`) | `Tes/NilaiKomponen` | `nilai.atur` |
| `/admin/tes/nilai` (filters date, room) | `Tes/Nilai` | `nilai.input` |
| `/admin/tes/nilai/sesi/{id}` (POST `simpan`) | `Tes/NilaiSesi` | `nilai.input` |
| `/admin/tes/nilai/riwayat/{resultId}` (JSON versions) | — | `nilai.input` |
| `/admin/tes/nilai/persetujuan` | `Tes/NilaiPersetujuan` | `nilai.setujui` |
| `/admin/tes/nilai/persetujuan/sesi/{id}` (POST `setujui`, `umumkan`, `buka`, `catatan`) | `Tes/NilaiPersetujuanSesi` | `nilai.setujui` |

## Interface for other modules

- `Modules\Tes\Libraries\PublishedScores::forRegistration(int $registrationId): ?array` — null until announced;
  then `components` (name, kind, formatted value), `total`, `weightedTotal`, `publishedAt`. Never notes.
- `Modules\Tes\Models\TestSummaryModel::forRegistration()` — the summary row for staff use (stage 13 results).

Demo (`spmb:install --demo`): Akademik (0–100, weight 2), Literasi and Numerasi (0–100, weight 1), Baca Al-Qur'an
(A–D) and Wawancara (A–C); draft scores for demo children already recorded present.
