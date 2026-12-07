<?php

declare(strict_types=1);

namespace Tests\Support\Pendaftaran;

use App\Models\UserModel;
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
     * A wave of the current academic year, open now unless times are given. The number defaults to the
     * next free one of the year.
     *
     * @param array<string, mixed> $overrides
     */
    protected function makeWave(array $overrides = []): int
    {
        $yearId = (int) ($overrides['academic_year_id'] ?? $this->currentYearId());
        $waves  = model(RegistrationWaveModel::class, false);
        $number = $overrides['number'] ?? (int) ($waves->withDeleted()->selectMax('number')->where('academic_year_id', $yearId)->first()['number'] ?? 0) + 1;

        return (int) $waves->insert($overrides + [
            'academic_year_id' => $yearId,
            'number'           => $number,
            'name'             => 'Gelombang ' . $number,
            'opens_at'         => date('Y-m-d H:i:s', strtotime('-10 days')),
            'closes_at'        => date('Y-m-d H:i:s', strtotime('+10 days')),
            'quota_mode'       => 'none',
            'is_active'        => 1,
        ]);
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
