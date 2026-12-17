<?php

declare(strict_types=1);

use App\Enums\SchoolStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Central: one row per school on the platform (D-165). The id is a UUID v7; it names the school's cache prefix,
 * storage prefix and travels in queued jobs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('slug', 40)->unique();
            $table->text('name');
            $table->text('status')->default(SchoolStatus::Active->value);
            $table->string('database_name', 63)->unique();
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE schools ADD CONSTRAINT schools_status_check CHECK (status IN ('.SchoolStatus::sqlList().'))');
    }

    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
