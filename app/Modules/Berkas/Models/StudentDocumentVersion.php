<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Models;

use App\Modules\Pendaftaran\Models\Concerns\AppendOnlyRows;
use App\Platform\Audit\Models\AppendOnlyBuilder;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One file uploaded for a student document (D-118, D-244), append-only. The file lives on the private school disk
 * (`file_path`), never public. `uploaded_by` NULL means the applicant.
 *
 * @property int $id
 * @property int $student_document_id
 * @property string $file_path
 * @property string $original_name
 * @property string $mime
 * @property int $size_bytes
 * @property string $sha256
 * @property int|null $uploaded_by
 * @property Carbon $created_at
 * @property-read StudentDocument $document
 */
#[Connection('tenant')]
#[Table(name: 'student_document_versions')]
#[Fillable(['student_document_id', 'file_path', 'original_name', 'mime', 'size_bytes', 'sha256', 'uploaded_by'])]
#[UseEloquentBuilder(AppendOnlyBuilder::class)]
final class StudentDocumentVersion extends Model
{
    use AppendOnlyRows;

    public const null UPDATED_AT = null;

    /**
     * @return BelongsTo<StudentDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(StudentDocument::class, 'student_document_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_document_id' => 'integer',
            'size_bytes' => 'integer',
            'uploaded_by' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
