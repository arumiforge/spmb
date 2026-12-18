<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: registration waves of an academic year (D-121, D-224). `number` 1–9 is the `{G}` token of the registration
 * number (D-226), unique per year among rows not deleted. Times are UTC instants, entered in the school's time zone.
 * Active waves of one year must not overlap (checked by App\Modules\Pengaturan\Actions\SaveRegistrationWave); the
 * status (not open yet, open, closed, finished) is derived, not stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_waves', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->smallInteger('number');
            $table->text('name');
            $table->text('name_en')->nullable();
            $table->text('name_ar')->nullable();
            $table->timestampTz('opens_at');
            $table->timestampTz('closes_at');
            $table->integer('quota')->nullable();
            $table->text('quota_mode')->default(QuotaMode::None->value);
            $table->integer('online_quota')->nullable();
            $table->timestampTz('announcement_at')->nullable();
            $table->timestampTz('reregistration_starts_at')->nullable();
            $table->timestampTz('reregistration_ends_at')->nullable();
            $table->boolean('test_schedule_pending')->default(false);
            $table->text('description')->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        EnumCheck::add('registration_waves', 'quota_mode', QuotaMode::class);
        DB::statement('ALTER TABLE registration_waves ADD CONSTRAINT registration_waves_number_check CHECK (number BETWEEN 1 AND 9)');
        DB::statement('ALTER TABLE registration_waves ADD CONSTRAINT registration_waves_closes_at_check CHECK (closes_at > opens_at)');
        DB::statement('CREATE UNIQUE INDEX registration_waves_academic_year_id_number_unique ON registration_waves (academic_year_id, number) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_waves');
    }
};
