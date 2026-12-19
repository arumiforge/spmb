<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: an optional quota per class for the current academic year (D-255, R7-2). Empty means no limit; registrations
 * that are not cancelled or deleted count (App\Modules\Pendaftaran\Quota\ClassQuota).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_types', function (Blueprint $table): void {
            $table->integer('quota')->nullable();
        });

        DB::statement('ALTER TABLE class_types ADD CONSTRAINT class_types_quota_check CHECK (quota IS NULL OR quota >= 1)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE class_types DROP CONSTRAINT IF EXISTS class_types_quota_check');

        Schema::table('class_types', function (Blueprint $table): void {
            $table->dropColumn('quota');
        });
    }
};
