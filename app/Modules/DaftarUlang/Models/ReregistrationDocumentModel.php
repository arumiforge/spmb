<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Models;

use CodeIgniter\Model;

/**
 * Paper originals checked at re-registration (table reregistration_documents, D-127, D-160): one row per
 * registration and document type once something was recorded (received, returned or a note). Not Auditable:
 * Services\PaperOriginals is the only writer and logs one audit event per change.
 */
class ReregistrationDocumentModel extends Model
{
    public const NOTE_MAX = 255;

    protected $table         = 'reregistration_documents';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'registration_id', 'document_type_id', 'received_at', 'received_by', 'returned_at', 'returned_by', 'note',
    ];

    /**
     * Rows of a registration keyed by document type id.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forRegistration(int $registrationId): array
    {
        $out = [];

        foreach ($this->where('registration_id', $registrationId)->findAll() as $row) {
            $out[(int) $row['document_type_id']] = $row;
        }

        return $out;
    }
}
