<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Enums\GuardianRelation;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: father, mother and guardian of a student (D-240, D-107, D-120; data dictionary C.3), one row of each. NIK is
 * encrypted with a blind index. No occupation, education or income here: those live only in the interview (D-126).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guardians', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->text('relation');
            $table->text('name')->nullable();
            $table->text('guardian_relation')->nullable();
            $table->boolean('is_alive')->nullable();
            $table->text('nik')->nullable();
            $table->string('nik_bidx', 32)->nullable()->index();
            $table->text('phone')->nullable();
            $table->text('email')->nullable();
            $table->text('address')->nullable();
            $table->timestampsTz();

            $table->unique(['student_id', 'relation']);
        });

        EnumCheck::add('guardians', 'relation', GuardianRelation::class);
    }

    public function down(): void
    {
        Schema::dropIfExists('guardians');
    }
};
