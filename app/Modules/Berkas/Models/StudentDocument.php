<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Models;

use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\Student;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One document type of a registration (D-118, D-240) with its status and current file version. Every change is
 * audited (applicant data).
 *
 * @property int $id
 * @property int $registration_id
 * @property int $student_id
 * @property int $document_type_id
 * @property StudentDocumentStatus $status
 * @property int|null $current_version_id
 * @property Carbon|null $received_at
 * @property int|null $received_by
 * @property string|null $receipt_note
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Registration $registration
 * @property-read Student $student
 * @property-read DocumentType $documentType
 * @property-read StudentDocumentVersion|null $currentVersion
 */
#[Connection('tenant')]
#[Table(name: 'student_documents')]
#[Fillable([
    'registration_id', 'student_id', 'document_type_id', 'status', 'current_version_id', 'received_at', 'received_by',
    'receipt_note', 'verified_by', 'verified_at', 'note',
])]
final class StudentDocument extends Model implements Auditable
{
    use AuditsChanges;

    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<DocumentType, $this>
     */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    /**
     * @return BelongsTo<StudentDocumentVersion, $this>
     */
    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(StudentDocumentVersion::class, 'current_version_id');
    }

    /**
     * @return HasMany<StudentDocumentVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(StudentDocumentVersion::class);
    }

    public function auditSensitiveAttributes(): array
    {
        return [];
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
            'registration_id' => 'integer',
            'student_id' => 'integer',
            'document_type_id' => 'integer',
            'status' => StudentDocumentStatus::class,
            'current_version_id' => 'integer',
            'received_at' => 'datetime',
            'received_by' => 'integer',
            'verified_by' => 'integer',
            'verified_at' => 'datetime',
        ];
    }
}
