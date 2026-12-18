<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Models;

use App\Models\User;
use App\Modules\Berkas\Models\StudentDocument;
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
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\FormDefinition;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Override;

/**
 * One registration of a student in an academic year (D-240, data dictionary C.3). The number never changes (D-117);
 * `initial_wave_number` and `initial_class_code` freeze the `{G}` and `{K}` tokens at issue (D-242). The private link
 * is stored only as `access_token_hash` (App\Modules\Pendaftaran\Access\ApplicantAccessToken, D-241): hidden, and
 * logged as "diubah". Every change is audited; `registration_history` records the area changes.
 *
 * @property int $id
 * @property int $student_id
 * @property int $academic_year_id
 * @property string $registration_number
 * @property int $wave_id
 * @property int $initial_wave_number
 * @property int $class_type_id
 * @property int $initial_class_code
 * @property int|null $form_definition_id
 * @property RegistrationMethod $method
 * @property RegistrationChannel $channel
 * @property int|null $origin_school_reference_id
 * @property string|null $origin_school_name
 * @property string|null $origin_school_npsn
 * @property OriginSchoolType|null $origin_school_type
 * @property int|null $graduation_year
 * @property bool $has_guardian
 * @property string $contact_phone
 * @property ContactPhoneOwner $contact_phone_owner
 * @property string|null $alt_phone
 * @property string|null $contact_email
 * @property array<string, mixed> $custom_fields
 * @property RegistrationStatus $status
 * @property DocumentProgress $document_status
 * @property TestStatus $test_status
 * @property ResultStatus $result_status
 * @property ReregistrationStatus $reregistration_status
 * @property PaymentStatus $payment_status
 * @property EquipmentStatus $equipment_status
 * @property AdministrationStatus $administration_status
 * @property InterviewStatus $interview_status
 * @property bool $possible_duplicate
 * @property string|null $access_token_hash
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon $registered_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Student $student
 * @property-read AcademicYear $academicYear
 * @property-read RegistrationWave $wave
 * @property-read ClassType $classType
 * @property-read FormDefinition|null $formDefinition
 */
#[Connection('tenant')]
#[Table(name: 'registrations')]
#[Fillable([
    'student_id', 'academic_year_id', 'registration_number', 'wave_id', 'initial_wave_number', 'class_type_id',
    'initial_class_code', 'form_definition_id', 'method', 'channel', 'origin_school_reference_id', 'origin_school_name',
    'origin_school_npsn', 'origin_school_type', 'graduation_year', 'has_guardian', 'contact_phone',
    'contact_phone_owner', 'alt_phone', 'contact_email', 'custom_fields', 'status', 'document_status', 'test_status',
    'result_status', 'reregistration_status', 'payment_status', 'equipment_status', 'administration_status',
    'interview_status', 'possible_duplicate', 'notes', 'created_by', 'registered_at',
])]
#[Hidden(['access_token_hash'])]
final class Registration extends Model implements Auditable
{
    use AuditsChanges;
    use SoftDeletes;

    /** @var array<string, mixed> */
    #[Override]
    protected $attributes = ['custom_fields' => '{}'];

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Father, mother and guardian rows of the registration's student.
     *
     * @return HasMany<Guardian, $this>
     */
    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class, 'student_id', 'student_id');
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<RegistrationWave, $this>
     */
    public function wave(): BelongsTo
    {
        return $this->belongsTo(RegistrationWave::class, 'wave_id');
    }

    /**
     * @return BelongsTo<ClassType, $this>
     */
    public function classType(): BelongsTo
    {
        return $this->belongsTo(ClassType::class);
    }

    /**
     * @return BelongsTo<FormDefinition, $this>
     */
    public function formDefinition(): BelongsTo
    {
        return $this->belongsTo(FormDefinition::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<RegistrationHistory, $this>
     */
    public function history(): HasMany
    {
        return $this->hasMany(RegistrationHistory::class);
    }

    /**
     * @return HasMany<ConsentRecord, $this>
     */
    public function consents(): HasMany
    {
        return $this->hasMany(ConsentRecord::class);
    }

    /**
     * @return HasMany<StudentDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function auditSensitiveAttributes(): array
    {
        return ['access_token_hash'];
    }

    public function auditExcludedAttributes(): array
    {
        return [];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'academic_year_id' => 'integer',
            'wave_id' => 'integer',
            'initial_wave_number' => 'integer',
            'class_type_id' => 'integer',
            'initial_class_code' => 'integer',
            'form_definition_id' => 'integer',
            'method' => RegistrationMethod::class,
            'channel' => RegistrationChannel::class,
            'origin_school_reference_id' => 'integer',
            'origin_school_type' => OriginSchoolType::class,
            'graduation_year' => 'integer',
            'has_guardian' => 'boolean',
            'contact_phone_owner' => ContactPhoneOwner::class,
            'custom_fields' => 'array',
            'status' => RegistrationStatus::class,
            'document_status' => DocumentProgress::class,
            'test_status' => TestStatus::class,
            'result_status' => ResultStatus::class,
            'reregistration_status' => ReregistrationStatus::class,
            'payment_status' => PaymentStatus::class,
            'equipment_status' => EquipmentStatus::class,
            'administration_status' => AdministrationStatus::class,
            'interview_status' => InterviewStatus::class,
            'possible_duplicate' => 'boolean',
            'created_by' => 'integer',
            'registered_at' => 'datetime',
        ];
    }
}
