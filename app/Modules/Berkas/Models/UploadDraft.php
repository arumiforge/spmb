<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Models;

use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Models\DocumentType;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A file uploaded while the form is a draft (D-241, D-244), one per document type of the draft. Deleted with its draft;
 * moved into `student_document_versions` at submit. Not audited (not applicant data until submit).
 *
 * @property int $id
 * @property int $registration_draft_id
 * @property int $document_type_id
 * @property string $file_path
 * @property string $original_name
 * @property string $mime
 * @property int $size_bytes
 * @property string $sha256
 * @property Carbon $created_at
 * @property-read RegistrationDraft $draft
 * @property-read DocumentType $documentType
 */
#[Connection('tenant')]
#[Table(name: 'upload_drafts')]
#[Fillable(['registration_draft_id', 'document_type_id', 'file_path', 'original_name', 'mime', 'size_bytes', 'sha256'])]
final class UploadDraft extends Model
{
    public const null UPDATED_AT = null;

    /**
     * @return BelongsTo<RegistrationDraft, $this>
     */
    public function draft(): BelongsTo
    {
        return $this->belongsTo(RegistrationDraft::class, 'registration_draft_id');
    }

    /**
     * @return BelongsTo<DocumentType, $this>
     */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registration_draft_id' => 'integer',
            'document_type_id' => 'integer',
            'size_bytes' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
