<?php

declare(strict_types=1);

namespace Tests\Support\Pendaftaran;

use App\Models\UserModel;
use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pendaftaran\Models\StudentModel;

/**
 * Rows of the registration core (overhaul stage 3) for any module's tests, inserted through the models
 * without the services: academic years, classes, waves, students with a registration, staff users.
 *
 * The migrations leave one current academic year (the configured one, 2027/2028 by default) and the
 * class "Kelas Reguler" with code 1.
 */
trait RegistrationFixtures
{
    /**
     * @var array<int, int> academic year id => shared wave id (makeFromApplicantColumns)
     */
    private array $fixtureWaves = [];

    private int $registrationSequence = 0;

    protected function currentYearId(): int
    {
        return model(AcademicYearModel::class, false)->currentId();
    }

    protected function regularClassId(): int
    {
        return (int) model(ClassTypeModel::class, false)->byCode(1)['id'];
    }

    /**
     * @param array<string, mixed> $overrides
     */
    protected function makeAcademicYear(string $code, array $overrides = []): int
    {
        return (int) model(AcademicYearModel::class, false)->insert($overrides + [
            'code' => $code, 'name' => 'Tahun Ajaran ' . $code, 'status' => 'draft', 'is_current' => 0,
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    protected function makeClassType(int $code, string $name, array $overrides = []): int
    {
        return (int) model(ClassTypeModel::class, false)->insert($overrides + [
            'code' => $code, 'name' => $name, 'is_active' => 1, 'sort_order' => $code,
        ]);
    }

    /**
     * A wave of the current academic year, open now (the test clock, Time::now()) unless times are
     * given. The number defaults to the next free one of the year. The old columns starts_on and
     * ends_on (dates) and academic_year (code) are accepted too.
     *
     * @param array<string, mixed> $overrides
     */
    protected function makeWave(array $overrides = []): int
    {
        if (array_key_exists('starts_on', $overrides)) {
            $overrides['opens_at'] = $overrides['starts_on'] . ' 00:00:00';
        }

        if (array_key_exists('ends_on', $overrides)) {
            $overrides['closes_at'] = $overrides['ends_on'] . ' 23:59:59';
        }

        if (array_key_exists('academic_year', $overrides)) {
            $year                          = model(AcademicYearModel::class, false)->byCode((string) $overrides['academic_year']);
            $overrides['academic_year_id'] = $year === null ? $this->makeAcademicYear((string) $overrides['academic_year']) : (int) $year['id'];
        }

        unset($overrides['starts_on'], $overrides['ends_on'], $overrides['academic_year']);

        $yearId = (int) ($overrides['academic_year_id'] ?? $this->currentYearId());
        $number = $overrides['number'] ?? (int) (db_connect()->table('registration_waves')->selectMax('number')->where('academic_year_id', $yearId)->get()->getRow()->number ?? 0) + 1;
        $now    = Time::now();

        return (int) model(RegistrationWaveModel::class, false)->insert($overrides + [
            'academic_year_id' => $yearId,
            'number'           => $number,
            'name'             => 'Gelombang ' . $number,
            'opens_at'         => $now->subDays(10)->toDateTimeString(),
            'closes_at'        => $now->addDays(10)->toDateTimeString(),
            'quota_mode'       => 'none',
            'is_active'        => 1,
        ]);
    }

    /**
     * A registration from the old applicants-style columns (academic_year code, method online/offline,
     * previous_school_*, parent_phone, wave_id null), for tests written before the overhaul schema.
     * Registrations without a wave share one wave of their year.
     *
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed> RegistrationModel::withStudent() row
     */
    protected function makeFromApplicantColumns(array $overrides): array
    {
        $renamed = ['previous_school_id' => 'origin_school_id', 'previous_school_name' => 'origin_school_name', 'parent_phone' => 'contact_phone', 'parent_email' => 'contact_email'];

        foreach ($renamed as $old => $new) {
            if (array_key_exists($old, $overrides)) {
                $overrides[$new] = $overrides[$old];
                unset($overrides[$old]);
            }
        }

        if (isset($overrides['method']) && in_array($overrides['method'], ['online', 'offline'], true)) {
            $overrides['channel'] ??= $overrides['method'] === 'offline' ? 'admin' : 'public';
            $overrides['method'] = $overrides['method'] === 'offline' ? 'dibantu' : 'mandiri';
        }

        $yearId = $this->currentYearId();

        if (array_key_exists('academic_year', $overrides)) {
            $year   = model(AcademicYearModel::class, false)->byCode((string) $overrides['academic_year']);
            $yearId = $year === null ? $this->makeAcademicYear((string) $overrides['academic_year'], ['status' => 'draft']) : (int) $year['id'];
            unset($overrides['academic_year']);
            $overrides['academic_year_id'] = $yearId;
        }

        if (($overrides['wave_id'] ?? null) === null) {
            $this->fixtureWaves[$yearId] ??= $this->makeWave(['academic_year_id' => $yearId]);
            $overrides['wave_id'] = $this->fixtureWaves[$yearId];
        }

        return $this->makeRegistration($overrides);
    }

    /**
     * A student and a registration in the current year (or the year of the given wave). Student columns
     * may be overridden too; a wave is created when none is given.
     *
     * @param array<string, mixed> $overrides registrations and students columns
     *
     * @return array<string, mixed> RegistrationModel::withStudent() row
     */
    protected function makeRegistration(array $overrides = []): array
    {
        $this->registrationSequence++;
        $n = $this->registrationSequence;

        $student = array_intersect_key($overrides, array_flip(StudentModel::FIELDS)) + [
            'full_name'   => 'Ahmad Fauzi ' . self::sequenceWord($n),
            'name_key'    => 'ahmad fauzi ' . self::sequenceWord($n),
            'gender'      => 'L',
            'birth_place' => 'Kudus',
            'birth_date'  => '2015-05-17',
            'nisn'        => sprintf('01%08d', 1000 + $n),
            'religion'    => 'Islam',
        ];
        $studentId = (int) model(StudentModel::class, false)->insert($student);

        $waveId = (int) ($overrides['wave_id'] ?? $this->makeWave());
        $wave   = model(RegistrationWaveModel::class, false)->withDeleted()->find($waveId);
        $class  = model(ClassTypeModel::class, false)->withDeleted()->find((int) ($overrides['class_type_id'] ?? $this->regularClassId()));

        $registration = array_diff_key($overrides, array_flip(StudentModel::FIELDS)) + [
            'student_id'          => $studentId,
            'academic_year_id'    => (int) $wave['academic_year_id'],
            'registration_number' => sprintf('27%d%d%03d', (int) $wave['number'], (int) $class['code'], $n),
            'wave_id'             => $waveId,
            'initial_wave_number' => (int) $wave['number'],
            'class_type_id'       => (int) $class['id'],
            'initial_class_code'  => (int) $class['code'],
            'method'              => 'mandiri',
            'channel'             => 'public',
            'contact_phone'       => '081234567' . sprintf('%03d', $n),
            'contact_phone_owner' => 'mother',
            'registered_at'       => date('Y-m-d H:i:s'),
        ];
        $id = (int) model(RegistrationModel::class, false)->insert($registration);

        return model(RegistrationModel::class, false)->withStudent($id, true);
    }

    protected function makeStaff(string $group): User
    {
        $users = model(UserModel::class, false);
        $name  = 'u' . str_replace(['-', '_'], '', $group) . bin2hex(random_bytes(3));
        $users->save(new User(['username' => $name, 'email' => $name . '@example.test', 'password' => 'Rahasia-Kuat-2027', 'full_name' => 'Petugas ' . $group]));
        $user = $users->findById($users->getInsertID());
        $user->addGroup($group);

        return $user;
    }

    /**
     * Letters only, so the name key stays a valid normalised name ("1" → "a", "27" → "aa").
     */
    private static function sequenceWord(int $n): string
    {
        $word = '';

        for (; $n > 0; $n = intdiv($n - 1, 26)) {
            $word = chr(97 + ($n - 1) % 26) . $word;
        }

        return $word;
    }
}
