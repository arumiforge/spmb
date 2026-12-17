<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Database\Seeds;

use App\Models\UserModel;
use CodeIgniter\Database\Seeder;

/**
 * Development only (php spark spmb:install --demo): gives the demo Admin Sekolah account ("admin", from
 * App\Database\Seeds\DemoUserSeeder) the per-user interview permissions wawancara.view and wawancara.edit, so the
 * demo and the end-to-end tests can open and fill the Wawancara tab. No other account gets them: the interview
 * permission is in no role (D-126, D-130). Idempotent.
 */
class DemoInterviewSeeder extends Seeder
{
    public const USERNAME = 'admin';

    public function run(): void
    {
        if (ENVIRONMENT === 'production') {
            return;
        }

        $user = model(UserModel::class)->where('username', self::USERNAME)->first();

        if ($user === null) {
            return;
        }

        foreach (['wawancara.view', 'wawancara.edit'] as $permission) {
            if (! $user->hasPermission($permission)) {
                $user->addPermission($permission);
            }
        }
    }
}
