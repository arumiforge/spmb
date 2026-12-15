<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Development data (php spark spmb:install --demo) for Pengumuman (overhaul stage 13). Runs the seeders of the
 * two work packages when they exist: DemoAnnouncementSeeder (published, scheduled and draft announcements) and
 * DemoResultSeeder (draft and published admission results with their result announcement). Each is idempotent.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([DemoAnnouncementSeeder::class, DemoResultSeeder::class] as $class) {
            if (class_exists($class)) {
                $this->call($class);
            }
        }
    }
}
