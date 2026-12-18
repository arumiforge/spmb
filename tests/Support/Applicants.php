<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Pendaftaran\Enums\ContactPhoneOwner;
use App\Modules\Pendaftaran\Enums\Gender;
use App\Modules\Pendaftaran\Enums\GuardianRelation;
use App\Modules\Pendaftaran\Models\Guardian;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\Student;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;

/**
 * Builds complete applicants in the current school for tests: an academic year, an open wave and a class (created
 * once per call unless given), a student, father and mother, and the registration. All values are fictional.
 */
final class Applicants
{
    private static int $sequence = 0;

    /**
     * @param  array<string, mixed>  $student  student attributes to override
     * @param  array<string, mixed>  $registration  registration attributes to override
     */
    public static function registration(
        array $student = [],
        array $registration = [],
        ?RegistrationWave $wave = null,
        ?ClassType $classType = null,
    ): Registration {
        $wave ??= RegistrationWave::factory()->for(AcademicYear::factory()->current(), 'academicYear')->create();
        $classType ??= ClassType::factory()->create();
        $number = ++self::$sequence;

        $applicant = self::student($student);

        foreach ([GuardianRelation::Father, GuardianRelation::Mother] as $relation) {
            Guardian::query()->create([
                'student_id' => $applicant->id,
                'relation' => $relation,
                'name' => $relation === GuardianRelation::Father ? 'Bapak Contoh' : 'Ibu Contoh',
                'is_alive' => true,
                'phone' => '081200000'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
            ]);
        }

        return Registration::query()->create([
            'student_id' => $applicant->id,
            'academic_year_id' => $wave->academic_year_id,
            'registration_number' => sprintf('TEST-%d-%04d', $wave->number, $number),
            'wave_id' => $wave->id,
            'initial_wave_number' => $wave->number,
            'class_type_id' => $classType->id,
            'initial_class_code' => $classType->code,
            'origin_school_name' => 'SD Contoh',
            'graduation_year' => (int) now()->format('Y'),
            'contact_phone' => '081300000'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
            'contact_phone_owner' => ContactPhoneOwner::Mother,
            'registered_at' => now(),
            ...$registration,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function student(array $attributes = []): Student
    {
        return Student::query()->create([
            'full_name' => 'Murid Contoh',
            'gender' => Gender::Female,
            'birth_place' => 'Kota Contoh',
            'birth_date' => '2014-05-17',
            'nik' => '3300000000000001',
            'nisn' => '0140000001',
            'kk_number' => '3300000000000002',
            ...$attributes,
        ]);
    }
}
