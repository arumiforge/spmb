<?php

declare(strict_types=1);

namespace Tests\Support\Tes;

use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Tes\Models\TestAssignmentModel;
use Modules\Tes\Models\TestRoomModel;
use Modules\Tes\Models\TestSessionModel;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Registrations, rooms, sessions, assignments and staff for Tes tests (waves and staff come from
 * RegistrationFixtures).
 */
trait TesFixtures
{
    use RegistrationFixtures;

    private int $tesSequence = 0;

    /**
     * Registration of the current year (2027/2028 in tests); numbers PMB-2027-0001, -0002, ... in
     * insert order. Takes the old applicants-style columns (makeFromApplicantColumns).
     *
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed> RegistrationModel::withStudent() row
     */
    protected function makeApplicant(array $overrides = []): array
    {
        $this->tesSequence++;

        return $this->makeFromApplicantColumns($overrides + [
            'registration_number'  => sprintf('PMB-2027-%04d', $this->tesSequence),
            'method'               => $this->tesSequence % 2 === 0 ? 'offline' : 'online',
            'full_name'            => 'Siti Aminah ' . $this->tesSequence,
            'name_key'             => 'siti aminah ' . $this->tesSequence,
            'gender'               => 'P',
            'birth_place'          => 'Kudus',
            'birth_date'           => '2015-03-09',
            'address'              => 'Jl. Mawar 3',
            'parent_phone'         => '081234567890',
            'previous_school_name' => 'SD Negeri 1 Contoh',
            'registered_at'        => '2027-01-05 08:00:00',
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    protected function makeRoom(array $overrides = []): int
    {
        return (int) model(TestRoomModel::class, false)->insert($overrides + [
            'name'       => 'Ruang ' . ($this->tesSequence + 1),
            'capacity'   => 20,
            'location'   => 'Gedung A lantai 1',
            'sort_order' => 1,
            'is_active'  => 1,
        ]);
    }

    /**
     * Session on 2027-06-12 (a Saturday) 07:30–09:30 in a new room unless room_id is given.
     *
     * @param array<string, mixed> $overrides
     */
    protected function makeSession(array $overrides = []): int
    {
        $overrides['room_id'] ??= $this->makeRoom();

        if (array_key_exists('academic_year', $overrides)) {
            $overrides['academic_year_id'] = (int) (model(AcademicYearModel::class, false)->byCode((string) $overrides['academic_year'])['id'] ?? $this->makeAcademicYear((string) $overrides['academic_year'], ['status' => 'draft']));
            unset($overrides['academic_year']);
        }

        return (int) model(TestSessionModel::class, false)->insert($overrides + [
            'academic_year_id' => $this->currentYearId(),
            'wave_id'          => null,
            'test_date'        => '2027-06-12',
            'starts_at'        => '07:30:00',
            'ends_at'          => '09:30:00',
            'quota'            => 20,
            'label'            => 'Sesi 1',
            'is_active'        => 1,
        ]);
    }

    /**
     * Raw assignment for tests of read-side code. Real code assigns through
     * Services\Scheduler (package B) so the change is logged.
     *
     * @param array<string, mixed> $overrides
     */
    protected function makeAssignment(int $registrationId, int $sessionId, array $overrides = []): int
    {
        return (int) model(TestAssignmentModel::class, false)->insert($overrides + [
            'registration_id' => $registrationId,
            'session_id'      => $sessionId,
            'status'          => TestAssignmentModel::PENDING,
        ]);
    }
}
