<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Data move step 4 (overhaul plan 2.9, docs/data-dictionary.md section 9): every applicant becomes a
 * student, guardians and a registration. The registration and the student keep the applicant's id, so
 * card tokens, test assignments, documents and audit entries keep pointing at the right child. The old
 * occupation and income answers move to the re-registration interview (D-126). The old tables stay until
 * DropOldRegistrationTables.
 *
 * down() empties the new tables again; the old tables still hold the data at that point. To roll back a
 * deployed switch, restore the backup taken before it (docs/deployment.md).
 */
class MoveApplicantsToRegistrations extends Migration
{
    private const MOVED_NOTE = 'Data pekerjaan dan penghasilan dipindahkan dari formulir pendaftaran lama.';

    /**
     * @var array<string, int> academic year code → id
     */
    private array $years = [];

    /**
     * @var array<int, array{year: int, number: int}> wave id → year id and number
     */
    private array $waves = [];

    /**
     * @var array<string, int> lower-case label → id
     */
    private array $occupations = [];

    /**
     * @var array<string, int>
     */
    private array $bands = [];

    public function up(): void
    {
        if (! $this->db->tableExists('applicants')) {
            return;
        }

        $this->years       = array_map('intval', array_column($this->db->table('academic_years')->get()->getResultArray(), 'id', 'code'));
        $this->occupations = $this->labels('occupations');
        $this->bands       = $this->labels('income_bands');

        foreach ($this->db->table('registration_waves')->get()->getResultArray() as $wave) {
            $this->waves[(int) $wave['id']] = ['year' => (int) $wave['academic_year_id'], 'number' => (int) $wave['number']];
        }

        $class = $this->db->table('class_types')->where('code', 1)->get()->getRowArray()
            ?? $this->db->table('class_types')->orderBy('code', 'ASC')->get(1)->getRowArray();
        $testStatus = $this->testStatuses();

        $this->db->transStart();

        foreach ($this->db->table('applicants')->orderBy('id', 'ASC')->get()->getResultArray() as $applicant) {
            $yearId = $this->years[trim((string) $applicant['academic_year'])] ?? $this->yearFor((string) $applicant['academic_year']);
            $waveId = $this->waveFor($applicant, $yearId);
            $id     = (int) $applicant['id'];

            $this->db->table('students')->insert($this->student($applicant));
            $guardians = $this->guardians($applicant);

            $this->db->table('registrations')->insert([
                'id'                  => $id,
                'student_id'          => $id,
                'academic_year_id'    => $yearId,
                'registration_number' => $applicant['registration_number'],
                'wave_id'             => $waveId,
                'initial_wave_number' => $this->waves[$waveId]['number'],
                'class_type_id'       => (int) $class['id'],
                'initial_class_code'  => (int) $class['code'],
                'method'              => $applicant['method'] === 'offline' ? 'dibantu' : 'mandiri',
                'channel'             => $applicant['method'] === 'offline' ? 'admin' : 'public',
                ...$this->originSchool($applicant),
                'graduation_year'       => $applicant['graduation_year'],
                'has_guardian'          => (int) ($applicant['has_guardian'] ?? 0),
                'contact_phone'         => (string) $applicant['parent_phone'],
                'contact_phone_owner'   => 'other',
                'contact_email'         => $applicant['parent_email'],
                'status'                => $applicant['status'],
                'document_status'       => $applicant['document_status'],
                'test_status'           => $testStatus[$id] ?? 'unscheduled',
                'possible_duplicate'    => (int) $applicant['possible_duplicate'],
                'access_token_hash'     => $applicant['access_token_hash'],
                'notes'                 => $applicant['notes'],
                'created_by'            => $applicant['created_by'],
                'registered_at'         => $applicant['registered_at'],
                'created_at'            => $applicant['created_at'],
                'updated_at'            => $applicant['updated_at'],
                'deleted_at'            => $applicant['deleted_at'],
            ]);

            $this->interview($id, $applicant, $guardians);
        }

        $this->db->transComplete();

        $this->bumpAutoIncrement('students');
        $this->bumpAutoIncrement('registrations');
    }

    public function down(): void
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach (['interview_guardians', 'interviews', 'consent_records', 'registration_history', 'registrations', 'guardians', 'students'] as $table) {
                $this->db->table($table)->truncate();
            }
        } finally {
            $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    /**
     * @param array<string, mixed> $a
     *
     * @return array<string, mixed>
     */
    private function student(array $a): array
    {
        $row = ['id' => (int) $a['id']];

        foreach ([
            'full_name', 'name_key', 'gender', 'birth_place', 'birth_date', 'nik', 'nisn', 'kk_number', 'religion', 'address',
            'village', 'district', 'regency', 'province', 'province_code', 'regency_code', 'district_code', 'village_code', 'phone',
            'created_at', 'updated_at', 'deleted_at',
        ] as $column) {
            $row[$column] = $a[$column] ?? null;
        }

        return $row;
    }

    /**
     * Father, mother and guardian rows for the names (and old answers) that were filled in.
     *
     * @param array<string, mixed> $a
     *
     * @return array<string, int> relation → guardian id
     */
    private function guardians(array $a): array
    {
        $ids = [];

        foreach (['father', 'mother', 'guardian'] as $relation) {
            $name       = self::text($a[$relation . '_name'] ?? null);
            $occupation = self::text($a[$relation . '_occupation'] ?? null);
            $income     = self::text($a[$relation . '_income'] ?? null);
            $kin        = $relation === 'guardian' ? self::text($a['guardian_relation'] ?? null) : null;

            if ($relation === 'guardian' && (int) ($a['has_guardian'] ?? 0) !== 1 && $name === null && $kin === null) {
                continue;
            }

            if ($name === null && $occupation === null && $income === null && $kin === null) {
                continue;
            }

            $this->db->table('guardians')->insert([
                'student_id'        => (int) $a['id'],
                'relation'          => $relation,
                'name'              => $name,
                'guardian_relation' => $kin === null ? null : mb_substr($kin, 0, 30),
                'is_alive'          => $occupation !== null && mb_strtolower($occupation) === 'sudah meninggal' ? 0 : null,
                'created_at'        => $a['created_at'],
                'updated_at'        => $a['updated_at'],
            ]);
            $ids[$relation] = (int) $this->db->insertID();
        }

        return $ids;
    }

    /**
     * Old occupation and income answers as an interview that has not happened yet (status "belum").
     *
     * @param array<string, mixed> $a
     * @param array<string, int>   $guardians
     */
    private function interview(int $registrationId, array $a, array $guardians): void
    {
        $rows  = [];
        $notes = [self::MOVED_NOTE];

        foreach ($guardians as $relation => $guardianId) {
            $occupation = self::text($a[$relation . '_occupation'] ?? null);
            $income     = self::text($a[$relation . '_income'] ?? null);

            if ($occupation === null && $income === null) {
                continue;
            }

            $deceased = $occupation !== null && mb_strtolower($occupation) === 'sudah meninggal';
            $row      = [
                'guardian_id'      => $guardianId,
                'occupation_id'    => null,
                'occupation_other' => null,
                'income_status'    => $deceased ? 'not_applicable' : 'unknown',
                'income_band_id'   => null,
            ];

            if ($occupation !== null && ! $deceased) {
                $row['occupation_id'] = $this->occupations[mb_strtolower($occupation)] ?? null;
                $row['occupation_other'] = $row['occupation_id'] === null ? mb_substr($occupation, 0, 60) : null;
            }

            if ($income !== null && ! $deceased) {
                if (mb_strtolower($income) === 'tidak berpenghasilan') {
                    $row['income_status'] = 'no_income';
                } elseif (isset($this->bands[mb_strtolower($income)])) {
                    $row['income_status']  = 'known';
                    $row['income_band_id'] = $this->bands[mb_strtolower($income)];
                } else {
                    $notes[] = 'Penghasilan ' . self::RELATION_LABELS[$relation] . ' (isian lama): ' . mb_substr($income, 0, 100);
                }
            }

            $rows[] = $row;
        }

        if ($rows === []) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('interviews')->insert([
            'registration_id' => $registrationId,
            'status'          => 'belum',
            'notes'           => implode("\n", $notes),
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
        $interviewId = (int) $this->db->insertID();

        foreach ($rows as $row) {
            $this->db->table('interview_guardians')->insert($row + ['interview_id' => $interviewId, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    private const RELATION_LABELS = ['father' => 'ayah', 'mother' => 'ibu', 'guardian' => 'wali'];

    /**
     * Origin school: the list entry (with NPSN and SD/MI type) or the typed name.
     *
     * @param array<string, mixed> $a
     *
     * @return array<string, mixed>
     */
    private function originSchool(array $a): array
    {
        $school = null;

        if (! empty($a['previous_school_id']) && $this->db->tableExists('ref_sekolah')) {
            $school = $this->db->table('ref_sekolah')->select('id, npsn, name, level')->where('id', (int) $a['previous_school_id'])->get()->getRowArray();
        }

        if ($school === null) {
            return [
                'origin_school_id'   => null,
                'origin_school_name' => self::text($a['previous_school_name'] ?? null),
                'origin_school_npsn' => null,
                'origin_school_type' => null,
            ];
        }

        $level = strtoupper((string) $school['level']);

        return [
            'origin_school_id'   => (int) $school['id'],
            'origin_school_name' => self::text($a['previous_school_name'] ?? null),
            'origin_school_npsn' => $school['npsn'],
            'origin_school_type' => in_array($level, ['SD', 'MI'], true) ? $level : 'other',
        ];
    }

    /**
     * The applicant's wave; for applicants without one, the wave of their year whose dates cover the
     * registration time, else the nearest earlier one, else the first; a year without any wave gets a
     * closed "Gelombang 1" over the registration dates.
     *
     * @param array<string, mixed> $a
     */
    private function waveFor(array $a, int $yearId): int
    {
        $id = (int) ($a['wave_id'] ?? 0);

        if ($id > 0 && isset($this->waves[$id]) && $this->waves[$id]['year'] === $yearId) {
            return $id;
        }

        $at  = (string) $a['registered_at'];
        $row = $this->db->table('registration_waves')->select('id')->where('academic_year_id', $yearId)
            ->where('opens_at <=', $at)->where('closes_at >=', $at)->orderBy('deleted_at IS NULL', 'DESC', false)->orderBy('opens_at', 'ASC')->get(1)->getRowArray()
            ?? $this->db->table('registration_waves')->select('id')->where('academic_year_id', $yearId)
                ->where('opens_at <=', $at)->orderBy('opens_at', 'DESC')->get(1)->getRowArray()
            ?? $this->db->table('registration_waves')->select('id')->where('academic_year_id', $yearId)
                ->orderBy('opens_at', 'ASC')->get(1)->getRowArray();

        if ($row !== null) {
            return (int) $row['id'];
        }

        $range = $this->db->table('applicants')->select('MIN(registered_at) AS first, MAX(registered_at) AS last')
            ->where('academic_year', $a['academic_year'])->get()->getRowArray();
        $now = date('Y-m-d H:i:s');
        $this->db->table('registration_waves')->insert([
            'academic_year_id' => $yearId,
            'number'           => 1,
            'name'             => 'Gelombang 1',
            'opens_at'         => substr((string) $range['first'], 0, 10) . ' 00:00:00',
            'closes_at'        => substr((string) $range['last'], 0, 10) . ' 23:59:59',
            'quota_mode'       => 'none',
            'is_active'        => 0,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        $id               = (int) $this->db->insertID();
        $this->waves[$id] = ['year' => $yearId, 'number' => 1];

        return $id;
    }

    /**
     * An academic year row for a code the first migration skipped (not "YYYY/YYYY+1"): kept as typed.
     */
    private function yearFor(string $code): int
    {
        $code = mb_substr(trim($code) === '' ? 'lama' : trim($code), 0, 9);

        if (! isset($this->years[$code])) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('academic_years')->insert([
                'code' => $code, 'name' => 'Tahun Ajaran ' . $code, 'status' => 'archived', 'is_current' => 0, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->years[$code] = (int) $this->db->insertID();
        }

        return $this->years[$code];
    }

    /**
     * Test status per applicant from its seat (pending and rescheduled seats count as scheduled).
     *
     * @return array<int, string>
     */
    private function testStatuses(): array
    {
        if (! $this->db->tableExists('test_assignments') || ! $this->db->fieldExists('applicant_id', 'test_assignments')) {
            return [];
        }

        $map = [];

        foreach ($this->db->table('test_assignments')->select('applicant_id, status')->get()->getResultArray() as $row) {
            $map[(int) $row['applicant_id']] = match ($row['status']) {
                'present' => 'present',
                'absent'  => 'absent',
                default   => 'scheduled',
            };
        }

        return $map;
    }

    /**
     * @return array<string, int>
     */
    private function labels(string $table): array
    {
        $map = [];

        foreach ($this->db->table($table)->select('id, label')->get()->getResultArray() as $row) {
            $map[mb_strtolower((string) $row['label'])] = (int) $row['id'];
        }

        return $map;
    }

    private function bumpAutoIncrement(string $table): void
    {
        $next = (int) ($this->db->table($table)->selectMax('id')->get()->getRow()->id ?? 0) + 1;
        $this->db->query('ALTER TABLE ' . $this->db->escapeIdentifiers($this->db->prefixTable($table)) . ' AUTO_INCREMENT = ' . $next);
    }

    private static function text(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
