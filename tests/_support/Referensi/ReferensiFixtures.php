<?php

declare(strict_types=1);

namespace Tests\Support\Referensi;

use App\Models\UserModel;
use CodeIgniter\Shield\Entities\User;
use Modules\Referensi\Models\SchoolModel;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Helpers for the Referensi tests: staff accounts, schools and registrations
 * written through the shared models.
 */
trait ReferensiFixtures
{
    use RegistrationFixtures;

    /**
     * Forgets the signed-in user of a previous test (the session outlives the database refresh).
     */
    protected function forgetSignedInUser(): void
    {
        $_SESSION = [];
        $this->resetServices();
    }

    protected static function fixture(string $name): string
    {
        return __DIR__ . '/fixtures/' . $name;
    }

    protected function makeStaff(string $username, ?string $group): User
    {
        $users = model(UserModel::class, false);
        $users->save(new User(['username' => $username, 'email' => $username . '@example.test', 'password' => 'Rahasia-Kuat-2027', 'full_name' => ucfirst($username) . ' Test']));
        $user = $users->findById($users->getInsertID());

        if ($group !== null) {
            $user->addGroup($group);
        }

        $user->activate();

        return $user;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function makeSchool(array $data): int
    {
        return (int) model(SchoolModel::class, false)->insert($data + ['level' => 'SD', 'province' => 'Jawa Tengah', 'regency' => 'Kab. Kudus', 'source' => 'manual']);
    }

    /**
     * A registration (old applicants-style columns are accepted, see makeFromApplicantColumns()).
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
     * A registration whose student has the given address columns.
     *
     * @param array<string, mixed> $address
     *
     * @return int the student id
     */
    protected function makeStudentAt(array $address): int
    {
        return (int) $this->makeRegistration($address)['student_id'];
    }
}
