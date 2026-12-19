<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pendaftaran\Enums\RegistrationChannel;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Referensi\Models\ReferenceSchool;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/../Pendaftaran/Form/Support.php';

if (! function_exists('statistikYear')) {
    /**
     * A fresh academic year of the current school with a known spread of registrations (D-262):
     *  - Gelombang 1: 5 active; Gelombang 2: 2 active, 1 cancelled, 1 deleted (never counted);
     *  - one new class for all of them;
     *  - status: 3 verified, 4 registered, 1 cancelled;
     *  - origin: 4 from reference school 99000001, 1 from 99000002, 2 typed names (one cancelled, not counted);
     *  - region: 4 in 33.04, 1 in 33.74, 1 with an unknown code, 1 empty (the cancelled one in 33.74);
     *  - channel: 3 online (one cancelled), the rest typed by staff.
     *
     * Every student carries the same identity numbers and the name "Rahasia Statistik", so a test can assert none
     * of it reaches the page or a CSV.
     *
     * @param  bool  $current  make it the school's current year (the page's default)
     */
    function statistikYear(bool $current = false): AcademicYear
    {
        if ($current) {
            AcademicYear::query()->where('is_current', true)->update(['is_current' => false]);
        }

        $year = AcademicYear::factory()->state($current ? ['is_current' => true] : [])->create();
        $first = RegistrationWave::factory()->for($year, 'academicYear')->number(1)->create();
        $second = RegistrationWave::factory()->for($year, 'academicYear')->number(2)->create();
        $class = ClassType::factory()->create(['code' => (int) ClassType::query()->max('code') + 1]);
        $berta = (int) ReferenceSchool::query()->where('npsn', '99000001')->value('id');
        $berta2 = (int) ReferenceSchool::query()->where('npsn', '99000002')->value('id');

        $make = static function (RegistrationWave $wave, array $registration, ?string $regency) use ($class): void {
            Applicants::registration(
                student: ['full_name' => 'Rahasia Statistik', 'nik' => '3374000000000123', 'nisn' => '0149999123', 'regency_code' => $regency],
                registration: [
                    'origin_school_reference_id' => null,
                    'origin_school_name' => 'SD Ketik Sendiri',
                    'channel' => RegistrationChannel::Admin,
                    ...$registration,
                ],
                wave: $wave,
                classType: $class,
            );
        };

        foreach (range(1, 5) as $index) {
            $make($first, [
                'origin_school_reference_id' => $index <= 4 ? $berta : $berta2,
                'origin_school_name' => null,
                'status' => $index <= 3 ? RegistrationStatus::Verified : RegistrationStatus::Registered,
                'channel' => $index <= 2 ? RegistrationChannel::Public : RegistrationChannel::Admin,
            ], match (true) {
                $index <= 4 => '33.04',
                default => '33.74',
            });
        }

        $make($second, [], '99.99');
        $make($second, ['origin_school_name' => ''], null);
        $make($second, ['status' => RegistrationStatus::Cancelled, 'channel' => RegistrationChannel::Public], '33.74');

        Applicants::registration(
            student: ['full_name' => 'Rahasia Statistik', 'regency_code' => '33.74'],
            registration: ['channel' => RegistrationChannel::Public],
            wave: $second,
            classType: $class,
        )->delete();

        return $year;
    }
}

if (! function_exists('statistikStaff')) {
    /**
     * A staff account in the current school; the school is then forgotten so the request resolves it by host.
     *
     * @param  SchoolRole|list<SchoolRole>  $roles
     * @param  list<string>  $permissions
     */
    function statistikStaff(SchoolRole|array $roles = [], array $permissions = []): User
    {
        $user = StaffAccounts::make($roles, $permissions);
        School::forgetCurrent();

        return $user;
    }
}
