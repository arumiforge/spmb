<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Enums\Gender;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: the master identity of a child (D-240, data dictionary C.3). NIK, NISN and KK number are encrypted
 * (`encrypted` casts) with blind indexes for lookups (App\Support\Security\BlindIndex); `name_key` is the normalised
 * name for duplicate checks. No occupation, education or income here (D-126, D-161).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->text('full_name');
            $table->text('name_key');
            $table->text('gender');
            $table->text('birth_place');
            $table->date('birth_date')->index();
            $table->text('nik')->nullable();
            $table->string('nik_bidx', 32)->nullable()->index();
            $table->text('nisn')->nullable();
            $table->string('nisn_bidx', 32)->nullable()->index();
            $table->text('kk_number')->nullable();
            $table->string('kk_bidx', 32)->nullable()->index();
            $table->text('religion')->nullable();
            $table->text('address')->nullable();
            $table->string('rt', 3)->nullable();
            $table->string('rw', 3)->nullable();
            $table->text('village')->nullable();
            $table->text('district')->nullable();
            $table->text('regency')->nullable();
            $table->text('province')->nullable();
            $table->string('village_code', 13)->nullable();
            $table->string('district_code', 8)->nullable();
            $table->string('regency_code', 5)->nullable();
            $table->string('province_code', 2)->nullable();
            $table->string('postal_code', 5)->nullable();
            $table->smallInteger('child_order')->nullable();
            $table->smallInteger('siblings_count')->nullable();
            $table->text('phone')->nullable();
            $table->text('achievements')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        EnumCheck::add('students', 'gender', Gender::class);
        DB::statement('CREATE INDEX students_name_key_trgm ON students USING gin (name_key gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
