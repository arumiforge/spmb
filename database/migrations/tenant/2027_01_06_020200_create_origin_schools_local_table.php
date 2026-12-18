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
 * Tenant: the school's own list of origin schools (D-057, D-211): schools missing from the national list, or added
 * by staff. An NPSN here must not exist in the reference list (checked by the app; no cross-database key, rewrite
 * plan §6.4). Deactivated rows stay for registrations that already name them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('origin_schools_local', function (Blueprint $table): void {
            $table->id();
            $table->text('npsn')->nullable()->unique();
            $table->text('name');
            $table->text('search_name');
            $table->text('level');
            $table->text('status')->nullable();
            $table->text('province_code')->nullable();
            $table->text('regency_code')->nullable()->index();
            $table->text('district_code')->nullable();
            $table->text('village_code')->nullable();
            $table->text('province_name')->nullable();
            $table->text('regency_name')->nullable();
            $table->text('district_name')->nullable();
            $table->text('village_name')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();
        });

        EnumCheck::add('origin_schools_local', 'level', SchoolLevel::class);
        EnumCheck::add('origin_schools_local', 'status', SchoolStatus::class, nullable: true);
        DB::statement('CREATE INDEX origin_schools_local_search_name_trgm ON origin_schools_local USING gin (search_name gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('origin_schools_local');
    }
};
