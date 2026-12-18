<?php

declare(strict_types=1);

use App\Modules\Referensi\Enums\SchoolLevel;
use App\Modules\Referensi\Enums\SchoolStatus;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Reference: SD and MI of Indonesia from the bundled lists (D-057, D-058, D-211). Region codes are matched from the
 * names in the source (null when no single region fits); the names are kept as the source wrote them. An import
 * upserts by NPSN, else by name + district + regency, never deletes and never changes `is_active` (D-058).
 * Shared by every school, written only by `php artisan referensi:import`. Public data, no personal data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools_reference', function (Blueprint $table): void {
            $table->id();
            $table->text('npsn')->nullable()->unique();
            $table->text('name');
            $table->text('search_name');
            $table->text('level');
            $table->text('status')->nullable();
            $table->text('province_code')->nullable();
            $table->text('regency_code')->nullable()->index();
            $table->text('district_code')->nullable()->index();
            $table->text('village_code')->nullable();
            $table->text('province_name')->nullable();
            $table->text('regency_name')->nullable();
            $table->text('district_name')->nullable();
            $table->text('village_name')->nullable();
            $table->text('source');
            $table->text('version');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index(['search_name', 'district_name', 'regency_name']);
        });

        EnumCheck::add('schools_reference', 'level', SchoolLevel::class);
        EnumCheck::add('schools_reference', 'status', SchoolStatus::class, nullable: true);
        DB::statement('CREATE INDEX schools_reference_search_name_trgm ON schools_reference USING gin (search_name gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('schools_reference');
    }
};
