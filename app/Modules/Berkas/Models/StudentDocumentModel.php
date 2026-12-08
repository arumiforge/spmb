<?php

declare(strict_types=1);

namespace Modules\Berkas\Models;

use App\Models\Concerns\Auditable;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

/**
 * Documents of a registration (table student_documents, D-118): one row per registration and
 * document type, with its status and current file version. Files are in student_document_versions.
 */
class StudentDocumentModel extends Model
{
    use Auditable;

    public const STATUSES = ['belum', 'diunggah', 'diterima', 'ditolak', 'perlu_diperbaiki'];

    protected $table         = 'student_documents';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'registration_id', 'student_id', 'document_type_id', 'status', 'current_version_id',
        'received_at', 'received_by', 'receipt_note', 'verified_by', 'verified_at', 'note',
    ];

    protected function initialize(): void
    {
        $this->registerAuditCallbacks();
    }

    /**
     * Documents of a registration keyed by document type id, each with its current file
     * (file_path, original_name, mime, size_bytes, uploaded_by; null when there is none).
     *
     * @return array<int, array<string, mixed>>
     */
    public function forRegistration(int $registrationId): array
    {
        $rows = $this->withFile()->where('d.registration_id', $registrationId)->get()->getResultArray();
        $out  = [];

        foreach ($rows as $row) {
            $out[(int) $row['document_type_id']] = $row;
        }

        return $out;
    }

    /**
     * One document of a registration with its current file, or null.
     *
     * @return array<string, mixed>|null
     */
    public function of(int $registrationId, int $typeId): ?array
    {
        return $this->withFile()
            ->where('d.registration_id', $registrationId)
            ->where('d.document_type_id', $typeId)
            ->get()->getRowArray();
    }

    /**
     * One document by id with its current file, or null.
     *
     * @return array<string, mixed>|null
     */
    public function findWithFile(int $id): ?array
    {
        return $this->withFile()->where('d.id', $id)->get()->getRowArray();
    }

    /**
     * Ids of the document types this student already handed in and the school accepted, in any
     * registration and year: such a paper document is never asked for again (D-118).
     *
     * @return list<int>
     */
    public function acceptedTypesOfStudent(int $studentId): array
    {
        $rows = $this->builder()->select('document_type_id')->distinct()
            ->where('student_id', $studentId)
            ->where('status', 'diterima')
            ->get()->getResultArray();

        return array_map('intval', array_column($rows, 'document_type_id'));
    }

    private function withFile(): BaseBuilder
    {
        return $this->db->table('student_documents d')
            ->select('d.*, v.file_path, v.original_name, v.mime, v.size_bytes, v.uploaded_by, v.created_at AS uploaded_at')
            ->join('student_document_versions v', 'v.id = d.current_version_id', 'left');
    }
}
