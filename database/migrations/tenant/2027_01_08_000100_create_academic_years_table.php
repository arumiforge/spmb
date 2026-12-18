<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Enums\AcademicYearStatus;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: academic years (D-224). `code` is `YYYY/YYYY`; at most one row is the current year (partial unique index,
 * kept by App\Modules\Pengaturan\Actions\SaveAcademicYear). Rows in use by waves (and later registrations) cannot be
 * deleted (RESTRICT); a year is archived instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 9)->unique();
            $table->text('name');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->text('status')->default(AcademicYearStatus::Draft->value);
            $table->boolean('is_current')->default(false);
            $table->timestampsTz();
        });

        EnumCheck::add('academic_years', 'status', AcademicYearStatus::class);
        DB::statement('CREATE UNIQUE INDEX academic_years_is_current_unique ON academic_years (is_current) WHERE is_current');
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_years');
    }
};
