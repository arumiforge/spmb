<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Enums\AdministrationStatus;
use App\Modules\Pendaftaran\Enums\ContactPhoneOwner;
use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Enums\EquipmentStatus;
use App\Modules\Pendaftaran\Enums\InterviewStatus;
use App\Modules\Pendaftaran\Enums\OriginSchoolType;
use App\Modules\Pendaftaran\Enums\PaymentStatus;
use App\Modules\Pendaftaran\Enums\RegistrationChannel;
use App\Modules\Pendaftaran\Enums\RegistrationMethod;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Enums\ReregistrationStatus;
use App\Modules\Pendaftaran\Enums\ResultStatus;
use App\Modules\Pendaftaran\Enums\TestStatus;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: one registration of a student in an academic year (D-240, data dictionary C.3). The number is unique and
 * never reused (D-117, D-242); `initial_wave_number` and `initial_class_code` freeze the `{G}` and `{K}` tokens at
 * issue. `form_definition_id` names the form version the applicant used (D-228), `custom_fields` holds the values of
 * the school's own fields. Only the SHA-256 of the private link token is stored (D-008, D-241).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->string('registration_number', 30)->unique();
            $table->foreignId('wave_id')->constrained('registration_waves')->restrictOnDelete();
            $table->smallInteger('initial_wave_number');
            $table->foreignId('class_type_id')->constrained('class_types')->restrictOnDelete();
            $table->smallInteger('initial_class_code');
            $table->foreignId('form_definition_id')->nullable()->constrained('form_definitions')->nullOnDelete();
            $table->text('method')->default(RegistrationMethod::Mandiri->value);
            $table->text('channel')->default(RegistrationChannel::Public->value);
            $table->bigInteger('origin_school_reference_id')->nullable();
            $table->text('origin_school_name')->nullable();
            $table->string('origin_school_npsn', 8)->nullable();
            $table->text('origin_school_type')->nullable();
            $table->smallInteger('graduation_year')->nullable();
            $table->boolean('has_guardian')->default(false);
            $table->text('contact_phone')->index();
            $table->text('contact_phone_owner');
            $table->text('alt_phone')->nullable();
            $table->text('contact_email')->nullable();
            $table->jsonb('custom_fields')->default('{}');
            $table->text('status')->default(RegistrationStatus::Registered->value);
            $table->text('document_status')->default(DocumentProgress::Incomplete->value);
            $table->text('test_status')->default(TestStatus::Unscheduled->value);
            $table->text('result_status')->default(ResultStatus::None->value);
            $table->text('reregistration_status')->default(ReregistrationStatus::Belum->value);
            $table->text('payment_status')->default(PaymentStatus::BelumBayar->value);
            $table->text('equipment_status')->default(EquipmentStatus::Belum->value);
            $table->text('administration_status')->default(AdministrationStatus::BelumLengkap->value);
            $table->text('interview_status')->default(InterviewStatus::Belum->value);
            $table->boolean('possible_duplicate')->default(false);
            $table->string('access_token_hash', 64)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('registered_at');
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['student_id', 'academic_year_id']);
            $table->index(['academic_year_id', 'status']);
            $table->index(['academic_year_id', 'wave_id']);
            $table->index(['academic_year_id', 'class_type_id']);
        });

        EnumCheck::add('registrations', 'method', RegistrationMethod::class);
        EnumCheck::add('registrations', 'channel', RegistrationChannel::class);
        EnumCheck::add('registrations', 'origin_school_type', OriginSchoolType::class, nullable: true);
        EnumCheck::add('registrations', 'contact_phone_owner', ContactPhoneOwner::class);
        EnumCheck::add('registrations', 'status', RegistrationStatus::class);
        EnumCheck::add('registrations', 'document_status', DocumentProgress::class);
        EnumCheck::add('registrations', 'test_status', TestStatus::class);
        EnumCheck::add('registrations', 'result_status', ResultStatus::class);
        EnumCheck::add('registrations', 'reregistration_status', ReregistrationStatus::class);
        EnumCheck::add('registrations', 'payment_status', PaymentStatus::class);
        EnumCheck::add('registrations', 'equipment_status', EquipmentStatus::class);
        EnumCheck::add('registrations', 'administration_status', AdministrationStatus::class);
        EnumCheck::add('registrations', 'interview_status', InterviewStatus::class);
        DB::statement('CREATE INDEX registrations_registration_number_trgm ON registrations USING gin (registration_number gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
