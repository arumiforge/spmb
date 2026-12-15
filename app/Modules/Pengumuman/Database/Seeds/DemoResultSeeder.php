<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use CodeIgniter\I18n\Time;
use Modules\Pendaftaran\Database\Seeds\DemoSeeder as PendaftaranDemo;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;

/**
 * Demo admission results for the current academic year (development only, called by the Pengumuman DemoSeeder):
 * a published result announcement "Hasil Seleksi Gelombang 1" with a few published results (the complete
 * example applicant among them, so the demo status page shows a result) and a few draft results still waiting
 * for approval. Idempotent: the announcement is matched by slug (deleted ones too) and results are only added
 * while the year has none.
 */
class DemoResultSeeder extends Seeder
{
    public const SLUG = 'hasil-seleksi-gelombang-1';

    /**
     * Published results, the example applicant's included.
     */
    private const PUBLISHED = 4;

    /**
     * Draft results waiting for approval.
     */
    private const DRAFTS = 4;

    public function run(): void
    {
        $yearId = model(AcademicYearModel::class, false)->currentId();
        $rows   = $this->registrations($yearId);

        if ($rows === []) {
            return;
        }

        $admin  = $this->db->table('users')->select('id')->where('username', 'admin')->get()->getRowArray();
        $userId = $admin === null ? null : (int) $admin['id'];
        $now    = Time::now();
        $shown  = $now->subDays(1)->setHour(8)->setMinute(0)->setSecond(0)->toDateTimeString();

        $announcementId = $this->announcement($yearId, (int) $rows[0]['wave_id'], $userId, $shown);

        if ($announcementId === null) {
            return;
        }

        if (model(AdmissionResultModel::class, false)->forRegistrations(array_map('intval', array_column($rows, 'id'))) !== []) {
            return;
        }

        $outcomes = ['diterima', 'diterima', 'cadangan', 'tidak_diterima'];
        $results  = model(AdmissionResultModel::class, false);
        $added    = ['published' => 0, 'draft' => 0];

        foreach ($rows as $index => $row) {
            $id      = (int) $row['id'];
            $example = $row['full_name'] === PendaftaranDemo::EXAMPLE_NAME;

            if ($example || $added['published'] < self::PUBLISHED) {
                $published = true;
            } elseif ($added['draft'] < self::DRAFTS) {
                $published = false;
            } else {
                break;
            }

            $outcome = $example ? 'diterima' : $outcomes[$index % count($outcomes)];
            $placed  = in_array($outcome, (array) setting('Pengumuman.placedOutcomes'), true);

            $results->insert([
                'registration_id' => $id,
                'announcement_id' => $published ? $announcementId : null,
                'outcome'         => $outcome,
                'class_type_id'   => $placed ? (int) $row['class_type_id'] : null,
                'note'            => $example ? 'Selamat, Ananda diterima di kelas pilihan.' : null,
                'status'          => $published ? AdmissionResultModel::PUBLISHED : AdmissionResultModel::DRAFT,
                'publish_at'      => $published ? $shown : null,
                'decided_by'      => $userId,
                'approved_by'     => $published ? $userId : null,
                'approved_at'     => $published ? $shown : null,
                'published_at'    => $published ? $shown : null,
            ]);

            if ($published) {
                $this->db->table('registrations')->where('id', $id)->update(['result_status' => 'published']);
            }

            $added[$published ? 'published' : 'draft']++;
        }

        if (is_cli() && array_sum($added) > 0) {
            CLI::write('  Hasil seleksi: ' . $added['published'] . ' diumumkan, ' . $added['draft'] . ' draf.');
        }
    }

    /**
     * Active registrations of the year, the complete example applicant first.
     *
     * @return list<array<string, mixed>>
     */
    private function registrations(int $yearId): array
    {
        $rows = $this->db->table('registrations r')
            ->select('r.id, r.wave_id, r.class_type_id, s.full_name')
            ->join('students s', 's.id = r.student_id')
            ->where('r.academic_year_id', $yearId)
            ->where('r.deleted_at', null)
            ->where('r.status <>', 'cancelled')
            ->orderBy('r.id', 'ASC')
            ->get()
            ->getResultArray();

        usort($rows, static fn (array $a, array $b): int => ($b['full_name'] === PendaftaranDemo::EXAMPLE_NAME) <=> ($a['full_name'] === PendaftaranDemo::EXAMPLE_NAME));

        return $rows;
    }

    /**
     * The demo result announcement, added when missing. Null when it was deleted (left alone).
     */
    private function announcement(int $yearId, int $waveId, ?int $userId, string $shown): ?int
    {
        $model = model(AnnouncementModel::class, false);
        $row   = $model->withDeleted()->where('slug', self::SLUG)->first();

        if ($row !== null) {
            return $row['deleted_at'] === null ? (int) $row['id'] : null;
        }

        return (int) $model->insert([
            'academic_year_id' => $yearId,
            'wave_id'          => $waveId,
            'kind'             => AnnouncementModel::RESULT,
            'slug'             => self::SLUG,
            'title'            => 'Hasil Seleksi Gelombang 1',
            'title_en'         => 'Selection results, round 1',
            'title_ar'         => 'نتائج القبول للدفعة الأولى',
            'body'             => "Hasil seleksi gelombang 1 sudah bisa dilihat.\n\nBuka halaman **Cek Status**, lalu masukkan nomor pendaftaran dan tanggal lahir anak. Hasil seleksi ada di bagian **Hasil Seleksi**.",
            'body_en'          => "The selection results for round 1 are ready.\n\nOpen **Check Status** and enter the registration number and the child's date of birth. The result is in the **Selection result** section.",
            'audience'         => json_encode(['wave_id' => $waveId]),
            'status'           => AnnouncementModel::PUBLISHED,
            'created_by'       => $userId,
            'approved_by'      => $userId,
            'approved_at'      => $shown,
            'publish_at'       => $shown,
            'published_at'     => $shown,
        ]);
    }
}
