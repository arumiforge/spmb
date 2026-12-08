<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use DateTimeImmutable;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Models\StudentDocumentModel;
use Modules\Berkas\Services\DocumentService;
use Modules\Berkas\Services\UploadRejected;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pendaftaran\Services\RegistrationService;

/**
 * Development data (php spark spmb:install --demo): a Tahfidz class with its extra statement beside the
 * regular class (the statement "data benar" for every class comes from the migration), the next academic
 * year as a draft, three waves with times for the current academic year (the first open now), about 30
 * registrations made through RegistrationService in both classes, and one "complete example" with every
 * field filled in, a guardian, a school from the list and (when the Berkas module is on) every document
 * uploaded and checked, so staff can see what a complete record looks like. Idempotent: the class, the
 * next year, waves and the 30 registrations only when missing, the example only when it does not exist yet.
 */
class DemoSeeder extends Seeder
{
    /**
     * Name of the complete example applicant (letters, spaces and "-" only, so staff can edit it).
     */
    public const EXAMPLE_NAME = 'Contoh Lengkap - Aisyah Putri Ramadhani';

    private const FIRST_NAMES = ['Ahmad', 'Siti', 'Muhammad', 'Nur', 'Rizky', 'Aisyah', 'Fajar', 'Dewi', 'Bayu', 'Putri', 'Dimas', 'Laila', 'Hafiz', 'Zahra', 'Ilham', 'Nabila', 'Raka', 'Salsabila', 'Yusuf', 'Kirana'];
    private const LAST_NAMES  = ['Pratama', 'Rahmawati', 'Hidayat', 'Lestari', 'Saputra', 'Maharani', 'Firmansyah', 'Anggraini', 'Nugroho', 'Wulandari', 'Ramadhan', 'Fitriani'];
    private const PLACES      = ['Kudus', 'Jepara', 'Pati', 'Demak', 'Semarang'];

    /**
     * Real villages around the first client (Kemendagri codes, D-111), so Statistik has meaningful
     * groups: village code, village, district, regency (display name). Province: Jawa Tengah (33).
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string}>
     */
    public const VILLAGES = [
        ['33.19.03.2006', 'Ploso', 'Jati', 'Kab. Kudus'],
        ['33.19.02.2021', 'Glantengan', 'Kota Kudus', 'Kab. Kudus'],
        ['33.18.10.1005', 'Pati Wetan', 'Pati', 'Kab. Pati'],
        ['33.19.03.2007', 'Jati Kulon', 'Jati', 'Kab. Kudus'],
        ['33.19.07.2001', 'Dersalam', 'Bae', 'Kab. Kudus'],
        ['33.20.06.1004', 'Bapangan', 'Jepara', 'Kab. Jepara'],
        ['33.19.03.2008', 'Getaspejaten', 'Jati', 'Kab. Kudus'],
        ['33.19.02.1001', 'Purwosari', 'Kota Kudus', 'Kab. Kudus'],
        ['33.21.11.1018', 'Bintoro', 'Demak', 'Kab. Demak'],
        ['33.19.01.2014', 'Kaliwungu', 'Kaliwungu', 'Kab. Kudus'],
        ['33.19.05.2009', 'Mejobo', 'Mejobo', 'Kab. Kudus'],
        ['33.18.11.2001', 'Wuwur', 'Gabus', 'Kab. Pati'],
        ['33.19.08.2001', 'Gribig', 'Gebog', 'Kab. Kudus'],
        ['33.19.07.2004', 'Gondangmanis', 'Bae', 'Kab. Kudus'],
        ['33.20.02.2003', 'Gerdu', 'Pecangaan', 'Kab. Jepara'],
        ['33.19.09.2018', 'Colo', 'Dawe', 'Kab. Kudus'],
        ['33.19.02.2012', 'Kramat', 'Kota Kudus', 'Kab. Kudus'],
        ['33.21.05.2001', 'Ploso', 'Karangtengah', 'Kab. Demak'],
        ['33.19.06.2009', 'Jekulo', 'Jekulo', 'Kab. Kudus'],
        ['33.18.10.1007', 'Pati Kidul', 'Pati', 'Kab. Pati'],
        ['33.19.04.2008', 'Undaan Kidul', 'Undaan', 'Kab. Kudus'],
        ['33.20.12.2001', 'Blimbingrejo', 'Nalumsari', 'Kab. Jepara'],
        ['33.21.06.2001', 'Doreng', 'Wonosalam', 'Kab. Demak'],
    ];

    /**
     * Addresses typed by hand before the region list existed (no codes), for Sekolah Asal → Alamat pendaftar.
     *
     * @var list<array{village: string, district: string, regency: string, province: string}>
     */
    private const TYPED_ADDRESSES = [
        ['village' => 'Ds. Getas Pejaten', 'district' => 'Kec. Jati', 'regency' => 'Kudus', 'province' => 'Jateng'],
        ['village' => 'Desa Contoh', 'district' => 'Bae', 'regency' => 'Kudus', 'province' => 'Jawa Tengah'],
        ['village' => 'Kel. Purwosari', 'district' => 'Kota Kudus', 'regency' => 'Kab. Kudus', 'province' => 'Jawa Tengah'],
    ];

    private const SCHOOLS = ['SD Negeri 1 Getas Pejaten', 'SD Negeri 2 Jati Kulon', 'MI NU Miftahul Huda', 'SD Muhammadiyah Kudus', 'SD Negeri 3 Purwosari', 'MI Qudsiyyah'];

    /**
     * The example applicant after run(): row, plain private-link token (only when created now) and whether it was created now.
     *
     * @var array{applicant: array<string, mixed>, token: string|null, created: bool}|null
     */
    public ?array $example = null;

    public function run(): void
    {
        $year   = model(AcademicYearModel::class, false)->currentOrFail();
        $waves  = model(RegistrationWaveModel::class, false);
        $yearId = (int) $year['id'];

        $this->seedTahfidz();
        $this->seedNextYear((string) $year['code']);

        if ($waves->withDeleted()->where('academic_year_id', $yearId)->countAllResults() === 0) {
            $at = static fn (int $days, string $time): string => date('Y-m-d', strtotime(($days >= 0 ? '+' : '') . $days . ' days')) . ' ' . $time;
            $waves->insert(['academic_year_id' => $yearId, 'number' => 1, 'name' => 'Gelombang 1', 'opens_at' => $at(-20, '08:00:00'), 'closes_at' => $at(25, '23:59:59'), 'quota' => 120, 'quota_mode' => 'close', 'announcement_at' => $at(40, '09:00:00'), 'is_active' => 1, 'description' => 'Gelombang pertama (data contoh).']);
            $waves->insert(['academic_year_id' => $yearId, 'number' => 2, 'name' => 'Gelombang 2', 'opens_at' => $at(26, '08:00:00'), 'closes_at' => $at(70, '23:59:59'), 'quota' => 80, 'quota_mode' => 'close', 'test_schedule_pending' => 1, 'is_active' => 1]);
            $waves->insert(['academic_year_id' => $yearId, 'number' => 3, 'name' => 'Gelombang 3', 'opens_at' => $at(71, '08:00:00'), 'closes_at' => $at(110, '23:59:59'), 'is_active' => 1]);
        }

        if (model(RegistrationModel::class, false)->withDeleted()->where('academic_year_id', $yearId)->countAllResults() === 0) {
            $this->seedRegistrations($yearId);
        }

        $this->example = $this->seedCompleteExample($yearId);
        $this->report();
    }

    /**
     * The demo's second class (D-115) and its extra statement (D-116). A real school's classes come from
     * its branding pack.
     */
    private function seedTahfidz(): void
    {
        $classes = model(ClassTypeModel::class, false);

        if ($classes->withDeleted()->where('code', 2)->countAllResults() > 0) {
            return;
        }

        $id = (int) $classes->insert([
            'code'        => 2, 'name' => 'Kelas Tahfidz', 'name_en' => "Qur'an memorisation class", 'name_ar' => 'فصل تحفيظ القرآن',
            'description' => "Kelas dengan program hafalan Al-Qur'an dan asrama (data contoh).", 'is_active' => 1, 'sort_order' => 2,
        ]);
        model(ClassStatementModel::class, false)->insert([
            'class_type_id' => $id, 'code' => 'siap_mondok', 'text' => 'Saya siap dan bersedia untuk mondok.',
            'text_en'       => 'I am ready and willing to live at the boarding school.', 'text_ar' => 'أنا مستعد وراغب في الإقامة في المعهد.',
            'is_required'   => 1, 'is_active' => 1, 'sort_order' => 1,
        ]);
    }

    /**
     * The next academic year as a draft, so Pengaturan → Tahun Ajaran shows more than one year.
     */
    private function seedNextYear(string $currentCode): void
    {
        $years = model(AcademicYearModel::class, false);
        $first = (int) substr($currentCode, 0, 4) + 1;
        $code  = $first . '/' . ($first + 1);

        if ($years->byCode($code) !== null) {
            return;
        }

        $years->insert([
            'code'      => $code,
            'name'      => 'Tahun Ajaran ' . $code,
            'starts_on' => $first . '-07-13',
            'ends_on'   => ($first + 1) . '-06-30',
            'status'    => 'draft',
        ]);
    }

    /**
     * About 30 registrations with a mix of classes, methods and statuses, and two possible duplicates.
     */
    private function seedRegistrations(int $yearId): void
    {
        $schools = $this->db->tableExists('ref_sekolah')
            ? $this->db->table('ref_sekolah')->select('id, npsn, level')->where('is_active', 1)->limit(20)->get()->getResultArray()
            : [];
        $service = new RegistrationService();
        $classes = model(ClassTypeModel::class, false)->active();
        $waves   = model(RegistrationWaveModel::class, false)->forYear($yearId);
        $staff   = $this->db->table('users')->select('id')->orderBy('id', 'ASC')->get(1)->getRowArray();
        mt_srand(2027);

        for ($i = 0; $i < 30; $i++) {
            $first  = self::FIRST_NAMES[$i % count(self::FIRST_NAMES)];
            $last   = self::LAST_NAMES[($i * 7) % count(self::LAST_NAMES)];
            $gender = in_array($first, ['Siti', 'Nur', 'Aisyah', 'Dewi', 'Putri', 'Laila', 'Zahra', 'Nabila', 'Salsabila', 'Kirana'], true) ? 'P' : 'L';
            $birth  = sprintf('%d-%02d-%02d', (int) date('Y') - 12 + ($i % 2), 1 + ($i * 5) % 12, 1 + ($i * 11) % 28);
            $school = $schools !== [] && $i % 4 !== 0 ? $schools[$i % count($schools)] : null;
            $class  = $classes[$i % 3 === 2 && count($classes) > 1 ? 1 : 0];
            $data   = [
                'class_type_id' => (int) $class['id'],
                'method'        => $i % 3 === 1 ? 'dibantu' : 'mandiri',
                'full_name'     => $first . ' ' . $last,
                'gender'        => $gender,
                'birth_place'   => self::PLACES[$i % count(self::PLACES)],
                'birth_date'    => $birth,
                'nisn'          => sprintf('01%08d', 12345 + $i * 97),
                'nik'           => $i % 3 === 0 ? null : sprintf('331901%010d', 4400000 + $i * 131),
                'religion'      => 'Islam',
                'address'       => 'Jl. Contoh No. ' . ($i + 1),
                'rt'            => '00' . (1 + $i % 5),
                'rw'            => '00' . (1 + $i % 3),
                ...($i % 10 === 9 ? self::TYPED_ADDRESSES[intdiv($i, 10)] : self::region(self::VILLAGES[$i % count(self::VILLAGES)])),
                'guardians' => [
                    'father' => ['name' => 'Bapak ' . $last],
                    'mother' => ['name' => 'Ibu ' . $last],
                ],
                'has_guardian'        => 0,
                'contact_phone'       => sprintf('0812%08d', 30000000 + $i * 1717),
                'contact_phone_owner' => $i % 2 === 0 ? 'mother' : 'father',
                'origin_school_id'    => $school === null ? null : (int) $school['id'],
                'origin_school_npsn'  => $school['npsn'] ?? null,
                'origin_school_type'  => $school === null ? null : (in_array($school['level'], ['SD', 'MI'], true) ? $school['level'] : 'other'),
                'origin_school_name'  => $school === null ? self::SCHOOLS[$i % count(self::SCHOOLS)] : null,
                'graduation_year'     => (int) date('Y') + 1,
                'statements'          => array_column(model(ClassStatementModel::class, false)->forClass((int) $class['id']), 'id'),
            ];

            // Two possible duplicates for the committee to review (same NISN / same name + birth date).
            if ($i === 28) {
                $data['nisn'] = sprintf('01%08d', 12345);
            } elseif ($i === 29) {
                $data['full_name']  = self::FIRST_NAMES[1] . ' ' . self::LAST_NAMES[7];
                $data['birth_date'] = sprintf('%d-%02d-%02d', (int) date('Y') - 11, 6, 12);
                $data['nik']        = null;
                $data['nisn']       = null;
            }

            // Spread registration times over the days the first wave has been open; a few on the backup form.
            $at      = min(time(), (int) strtotime('-' . (int) floor((29 - $i) * 0.6) . ' days ' . (8 + $i % 9) . ':' . sprintf('%02d', ($i * 13) % 60)));
            $backup  = $i % 7 === 3;
            $options = ['at' => new DateTimeImmutable(date('Y-m-d H:i:s', max($at, strtotime((string) $waves[0]['opens_at']))))];

            if ($backup) {
                $options += ['channel' => 'admin', 'staff_id' => $staff === null ? null : (int) $staff['id'], 'wave_id' => (int) $waves[0]['id']];
                $data['notes'] = 'Didaftarkan lewat formulir cadangan (data contoh).';
            } elseif (! (bool) setting('Pendaftaran.onlineOpen')) {
                $options += ['channel' => 'admin', 'wave_id' => (int) $waves[0]['id']];
            }

            $row = $service->register($data, $options)['registration'];

            if ($i % 5 === 0) {
                $service->changeStatus((int) $row['id'], 'verified', 'Data contoh');
            } elseif ($i === 17) {
                $service->changeStatus((int) $row['id'], 'cancelled', 'Data contoh');
            }
        }
    }

    /**
     * One registration with every field filled in (all optional fields too), a guardian, a school from
     * the list, verified, with every document uploaded and accepted.
     *
     * @return array{applicant: array<string, mixed>, token: string|null, created: bool}
     */
    private function seedCompleteExample(int $yearId): array
    {
        $model    = model(RegistrationModel::class, false);
        $existing = $model->listing(true)->where('r.academic_year_id', $yearId)->where('s.full_name', self::EXAMPLE_NAME)->get(1)->getRowArray();

        if ($existing !== null) {
            return ['applicant' => $existing, 'token' => null, 'created' => false];
        }

        $school = $this->db->tableExists('ref_sekolah')
            ? $this->db->table('ref_sekolah')->select('id, npsn, level')->where('is_active', 1)->whereIn('level', ['SD', 'MI'])
                ->orderBy("CASE WHEN regency LIKE '%Kudus%' THEN 0 ELSE 1 END", '', false)
                ->orderBy("CASE WHEN name = 'MI NU MIFTAHUL HUDA' THEN 0 ELSE 1 END", '', false)->orderBy('id', 'ASC')->get(1)->getRowArray()
            : null;
        $class = model(ClassTypeModel::class, false)->byCode(2) ?? model(ClassTypeModel::class, false)->active()[0];

        $data = [
            'class_type_id'  => (int) $class['id'],
            'method'         => 'mandiri',
            'full_name'      => self::EXAMPLE_NAME,
            'gender'         => 'P',
            'birth_place'    => 'Kudus',
            'birth_date'     => ((int) date('Y') - 12) . '-03-14',
            'nisn'           => '0129876543',
            'nik'            => '3319015403140002',
            'kk_number'      => '3319010101140009',
            'religion'       => 'Islam',
            'phone'          => '085712345678',
            'address'        => 'Jl. Sunan Muria No. 17',
            'rt'             => '003',
            'rw'             => '005',
            'postal_code'    => '59321',
            'child_order'    => 2,
            'siblings_count' => 3,
            'achievements'   => "Juara 1 lomba tartil tingkat kecamatan (data contoh).\nHafal juz 30.",
            ...self::region(self::VILLAGES[1]),
            'guardians' => [
                'father'   => ['name' => 'Ahmad Fauzan Ramadhan', 'is_alive' => 1, 'phone' => '081234567801'],
                'mother'   => ['name' => 'Siti Nurhaliza', 'is_alive' => 1, 'phone' => '081234567802'],
                'guardian' => ['name' => 'Khadijah Umar', 'guardian_relation' => 'Nenek', 'phone' => '081234567803'],
            ],
            'has_guardian'        => 1,
            'contact_phone'       => '081234567801',
            'contact_phone_owner' => 'father',
            'alt_phone'           => '081234567802',
            'contact_email'       => 'contoh.lengkap@example.com',
            'origin_school_id'    => $school === null ? null : (int) $school['id'],
            'origin_school_npsn'  => $school['npsn'] ?? null,
            'origin_school_type'  => $school['level'] ?? null,
            'origin_school_name'  => $school === null ? 'MI NU Miftahul Huda' : null,
            'graduation_year'     => (int) date('Y') + 1,
            'statements'          => array_column(model(ClassStatementModel::class, false)->forClass((int) $class['id']), 'id'),
            'notes'               => 'Data contoh: semua isian terisi, ada wali, dan semua berkas sudah diperiksa.',
        ];

        $service = new RegistrationService();
        $options = $service->publicClosedReason() === null ? [] : ['channel' => 'admin'];
        $result  = $service->register($data, $options);
        $id      = (int) $result['registration']['id'];

        // Public registrations carry no staff note; the example shows one anyway.
        $model->update($id, ['notes' => $data['notes']]);
        $this->attachDocuments($model->withStudent($id));
        $service->changeStatus($id, 'verified', 'Data contoh lengkap');

        return ['applicant' => $model->withStudent($id), 'token' => $result['token'], 'created' => true];
    }

    /**
     * Address fields (codes and display names) of a VILLAGES entry.
     *
     * @param array{0: string, 1: string, 2: string, 3: string} $village
     *
     * @return array<string, string>
     */
    public static function region(array $village): array
    {
        [$code, $name, $district, $regency] = $village;

        return [
            'village'       => $name,
            'district'      => $district,
            'regency'       => $regency,
            'province'      => 'Jawa Tengah',
            'province_code' => substr($code, 0, 2),
            'regency_code'  => substr($code, 0, 5),
            'district_code' => substr($code, 0, 8),
            'village_code'  => $code,
        ];
    }

    /**
     * Every active upload document type uploaded (generated sample images, a portrait for the photo)
     * and accepted, and every paper document recorded as received, when the Berkas module is on.
     *
     * @param array<string, mixed> $applicant RegistrationModel::withStudent() row
     */
    private function attachDocuments(array $applicant): void
    {
        if (! extension_loaded('gd') || ! class_exists(DocumentService::class) || ! service('modules')->isEnabled('Berkas') || ! $this->db->tableExists('student_documents')) {
            return;
        }

        if (model(StudentDocumentModel::class, false)->where('registration_id', $applicant['id'])->countAllResults() > 0) {
            return;
        }

        $staff   = $this->db->table('users')->select('id')->orderBy('id', 'ASC')->get(1)->getRowArray();
        $service = new DocumentService();

        foreach (model(DocumentTypeModel::class, false)->active() as $type) {
            if (($type['kind'] ?? 'upload') === 'paper') {
                if ($staff !== null) {
                    $service->receivePaper($applicant, $type, (int) $staff['id'], 'Data contoh: dokumen asli sudah dilihat.');
                }

                continue;
            }

            $tmp = $this->sampleDocument((string) $type['name'], (string) $applicant['full_name'], (string) $type['code'] === 'foto');

            try {
                $document = $service->upload($applicant, $type, $tmp, 'contoh-' . $type['code'] . '.jpg', null);

                if ($staff !== null) {
                    $service->verify($document, 'diterima', '', (int) $staff['id']);
                }
            } catch (UploadRejected) {
                // A type that does not take JPEG files stays empty.
            } finally {
                @unlink($tmp);
            }
        }
    }

    /**
     * A generated JPEG that is clearly not a real document; a simple portrait for the photo.
     */
    private function sampleDocument(string $title, string $name, bool $portrait): string
    {
        [$width, $height] = $portrait ? [480, 640] : [900, 600];
        $img              = imagecreatetruecolor($width, $height);
        $paper            = $portrait ? (int) imagecolorallocate($img, 214, 228, 240) : (int) imagecolorallocate($img, 245, 247, 250);
        $ink              = (int) imagecolorallocate($img, 31, 41, 55);
        imagefill($img, 0, 0, $paper);

        if ($portrait) {
            $skin = (int) imagecolorallocate($img, 224, 180, 150);
            $veil = (int) imagecolorallocate($img, 22, 101, 52);
            imagefilledellipse($img, 240, 300, 250, 300, $veil);
            imagefilledellipse($img, 240, 270, 150, 180, $skin);
            imagefilledrectangle($img, 90, 450, 390, 640, $veil);
            imagestring($img, 3, 20, 610, 'CONTOH PAS FOTO - BUKAN FOTO ASLI', $ink);
        } else {
            imagerectangle($img, 20, 20, $width - 21, $height - 21, $ink);
            imagestring($img, 5, 50, 60, 'CONTOH - ' . strtoupper($title), $ink);
            imagestring($img, 4, 50, 110, $name, $ink);
            imagestring($img, 3, 50, $height - 60, 'Data demo SPMB, bukan dokumen asli.', $ink);
        }

        $path = (string) tempnam(sys_get_temp_dir(), 'spmb');
        imagejpeg($img, $path, 85);

        return $path;
    }

    /**
     * Prints how to open the example (spark spmb:install --demo).
     */
    private function report(): void
    {
        if ($this->example === null || $this->silent || ! is_cli() || ENVIRONMENT === 'testing') {
            return;
        }

        $row = $this->example['applicant'];
        CLI::write('Complete example applicant: ' . $row['full_name'], 'green');
        CLI::write('  Registration number: ' . $row['registration_number'] . ', date of birth: ' . $row['birth_date'] . ' (for /cek-status)');

        if ($this->example['token'] !== null) {
            CLI::write('  Private link (shown once): ' . url_to('tautan', $this->example['token']));
        }
    }
}
