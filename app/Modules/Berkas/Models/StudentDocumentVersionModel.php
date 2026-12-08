<?php

declare(strict_types=1);

namespace Modules\Berkas\Models;

use CodeIgniter\Model;

/**
 * Files handed in for a student document (table student_document_versions), newest last.
 * Append-only: a replaced file keeps its version for the record.
 */
class StudentDocumentVersionModel extends Model
{
    protected $table         = 'student_document_versions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $updatedField  = '';
    protected $allowedFields = [
        'student_document_id', 'file_path', 'original_name', 'mime', 'size_bytes', 'sha256', 'uploaded_by',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function forDocument(int $documentId): array
    {
        return $this->where('student_document_id', $documentId)->orderBy('id', 'ASC')->findAll();
    }
}
