<?php

declare(strict_types=1);

use App\Enums\SchoolStatus;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Central: a new school is `provisioning` until every provisioning step is done (D-219). Replaces the CHECK of
 * `schools.status` with the enum's current cases.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        EnumCheck::replace('schools', 'status', SchoolStatus::class, 'central');
    }

    public function down(): void
    {
        // The old list without `provisioning`; schools still provisioning would break it, so they become suspended.
        DB::connection('central')->table('schools')->where('status', 'provisioning')->update(['status' => 'suspended']);
        DB::connection('central')->statement('ALTER TABLE schools DROP CONSTRAINT IF EXISTS schools_status_check');
        DB::connection('central')->statement("ALTER TABLE schools ADD CONSTRAINT schools_status_check CHECK (status IN ('active', 'suspended', 'archived'))");
    }
};
