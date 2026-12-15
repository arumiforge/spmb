<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\I18n\Time;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pengumuman\Models\AnnouncementModel;

/**
 * Demo announcements for the current academic year (development only, called by the Pengumuman DemoSeeder): two
 * published general announcements, one approved for next week (scheduled) and one draft. Times are relative to
 * the moment the seeder runs. Idempotent: matched by slug (deleted ones too), never changed once there.
 */
class DemoAnnouncementSeeder extends Seeder
{
    public function run(): void
    {
        $yearId = model(AcademicYearModel::class, false)->currentId();
        $model  = model(AnnouncementModel::class, false);
        $admin  = $this->db->table('users')->select('id')->where('username', 'admin')->get()->getRowArray();
        $userId = $admin === null ? null : (int) $admin['id'];
        $now    = Time::now();

        foreach ($this->announcements($now) as $row) {
            if ($model->withDeleted()->where('slug', $row['slug'])->countAllResults() > 0) {
                continue;
            }

            $approved = $row['status'] !== AnnouncementModel::DRAFT;

            $model->insert($row + [
                'academic_year_id' => $yearId,
                'kind'             => AnnouncementModel::GENERAL,
                'created_by'       => $userId,
                'approved_by'      => $approved ? $userId : null,
                'approved_at'      => $approved ? $now->subDays(1)->toDateTimeString() : null,
            ]);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function announcements(Time $now): array
    {
        $published = static fn (int $daysAgo): array => [
            'status'       => AnnouncementModel::PUBLISHED,
            'publish_at'   => $now->subDays($daysAgo)->setHour(8)->setMinute(0)->setSecond(0)->toDateTimeString(),
            'published_at' => $now->subDays($daysAgo)->setHour(8)->setMinute(0)->setSecond(0)->toDateTimeString(),
        ];

        return [
            [
                'slug'     => 'pendaftaran-gelombang-1-sudah-dibuka',
                'title'    => 'Pendaftaran gelombang 1 sudah dibuka',
                'title_en' => 'Registration round 1 is now open',
                'body'     => "Pendaftaran murid baru gelombang 1 sudah dibuka. Bapak/Ibu bisa mendaftar online dari HP atau komputer.\n\nSiapkan berkas berikut sebelum mengisi formulir:\n\n- Kartu Keluarga\n- Akta kelahiran\n- Pas foto terbaru\n\nJika ada pertanyaan, hubungi panitia lewat WhatsApp.",
                'body_en'  => "Registration for round 1 is now open. You can register online from a phone or a computer.\n\nPlease prepare these documents before you fill in the form:\n\n- Family card (Kartu Keluarga)\n- Birth certificate\n- A recent photo\n\nIf you have questions, contact the admission team on WhatsApp.",
            ] + $published(10),
            [
                'slug'  => 'jadwal-tes-gelombang-1',
                'title' => 'Jadwal tes gelombang 1',
                'body'  => "Tes gelombang 1 dilaksanakan di sekolah. Jadwal setiap calon murid bisa dilihat di halaman **Cek Status**.\n\nDatang 30 menit sebelum tes dimulai. Bawa kartu pendaftaran dan alat tulis.",
            ] + $published(2),
            [
                'slug'       => 'daftar-ulang-gelombang-1',
                'title'      => 'Daftar ulang gelombang 1',
                'body'       => "Calon murid yang diterima di gelombang 1 bisa daftar ulang di sekolah.\n\nBawa kartu pendaftaran dan dokumen asli. Panitia membantu Bapak/Ibu di ruang pendaftaran.",
                'status'     => AnnouncementModel::APPROVED,
                'publish_at' => $now->addDays(7)->setHour(8)->setMinute(0)->setSecond(0)->toDateTimeString(),
            ],
            [
                'slug'       => 'libur-panitia-akhir-pekan',
                'title'      => 'Panitia libur akhir pekan',
                'body'       => 'Panitia tidak melayani pendaftaran di sekolah pada hari Sabtu dan Minggu. Pendaftaran online tetap bisa dilakukan kapan saja.',
                'status'     => AnnouncementModel::DRAFT,
                'publish_at' => null,
            ],
        ];
    }
}
