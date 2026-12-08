<?php

declare(strict_types=1);

namespace Tests\Support\Kartu;

use CodeIgniter\Shield\Entities\User;
use Modules\Referensi\Models\SchoolModel;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Registrations, waves and staff for Kartu and Situs tests (on RegistrationFixtures).
 */
trait KartuFixtures
{
    use RegistrationFixtures;

    private int $sequence = 0;

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed> RegistrationModel::withStudent() row
     */
    private function makeApplicant(array $overrides = []): array
    {
        $this->sequence++;

        if (! array_key_exists('wave_id', $overrides)) {
            $overrides['wave_id'] = $this->makeWave(['name' => 'Gelombang Uji ' . $this->sequence]);
        }

        if (! array_key_exists('previous_school_id', $overrides) && ! array_key_exists('previous_school_name', $overrides)) {
            $overrides['previous_school_id'] = model(SchoolModel::class)->insert(['npsn' => '2031900' . $this->sequence, 'name' => 'SD Negeri ' . $this->sequence . ' Contoh', 'level' => 'SD', 'source' => 'manual']);
        }

        return $this->makeFromApplicantColumns($overrides + [
            'registration_number' => sprintf('PMB-2027-%04d', $this->sequence),
            'method'              => 'online',
            'full_name'           => 'Ahmad Fauzi ' . $this->sequence,
            'name_key'            => 'ahmad fauzi ' . $this->sequence,
            'gender'              => 'L',
            'birth_place'         => 'Kudus',
            'birth_date'          => '2015-05-17',
            'nik'                 => '3319011705150001',
            'nisn'                => '0151234567',
            'address'             => 'Jl. Melati 7',
            'parent_phone'        => '081234567890',
            'registered_at'       => '2027-01-05 08:00:00',
        ]);
    }

    private function makeUser(string $group): User
    {
        return $this->makeStaff($group);
    }
}
