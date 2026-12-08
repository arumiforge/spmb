<?php

declare(strict_types=1);

namespace Tests\Support\Pendaftaran;

use CodeIgniter\Shield\Entities\User;
use Config\Services;

/**
 * Shared helpers for tests written before the overhaul schema: staff users, waves with the old date
 * columns and registrations from old applicant-style columns, on top of RegistrationFixtures.
 */
trait PendaftaranFixtures
{
    use RegistrationFixtures;

    /**
     * Pendaftaran.* settings the tests may change; forgotten in tearDown.
     *
     * @var list<string>
     */
    protected array $pendaftaranSettings = [
        'academicYear', 'numberFormat', 'numberScope', 'onlineOpen', 'requiredFields', 'hiddenFields', 'statusCheckAttempts',
        'staffOnlyFields', 'occupationOptions', 'incomeOptions',
    ];

    /**
     * Drops the signed-in user and applicant grant left by an earlier test
     * (the database is refreshed, so that user no longer exists).
     */
    protected function resetVisitor(): void
    {
        $_SESSION = [];
        Services::resetSingle('auth');
        Services::resetSingle('applicantAccess');
    }

    protected function forgetPendaftaranSettings(): void
    {
        foreach ($this->pendaftaranSettings as $key) {
            setting()->forget('Pendaftaran.' . $key);
        }
    }

    protected function makeUser(string $group): User
    {
        return $this->makeStaff($group);
    }

    /**
     * A registration from old applicant-style columns (see makeFromApplicantColumns()).
     *
     * @param array<string, mixed> $data
     *
     * @return int the registration id
     */
    protected function makeApplicant(array $data = []): int
    {
        return (int) $this->makeFromApplicantColumns($data)['id'];
    }

    /**
     * Form input of a valid applicant (default settings: NISN required).
     *
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    protected function applicantInput(array $overrides = []): array
    {
        return $overrides + [
            'full_name'            => 'Ahmad Fauzi',
            'gender'               => 'L',
            'birth_place'          => 'Kudus',
            'birth_date'           => date('Y', strtotime('-12 years')) . '-05-17',
            'nisn'                 => '0123456789',
            'nik'                  => '3319011705150001',
            'religion'             => 'Islam',
            'address'              => 'Jl. Contoh No. 1, RT 01/RW 02',
            'village'              => 'Getas Pejaten',
            'district'             => 'Jati',
            'regency'              => 'Kudus',
            'province'             => 'Jawa Tengah',
            'father_name'          => 'Budi Santoso',
            'mother_name'          => 'Siti Aminah',
            'parent_phone'         => '0812-3456-7890',
            'parent_email'         => 'orangtua@example.test',
            'previous_school_name' => 'SD Negeri 1 Contoh',
            'graduation_year'      => date('Y', strtotime('+1 year')),
            // Consent checkbox of the public form's last step (ignored by the staff forms).
            'agree' => '1',
        ];
    }
}
