<?php

declare(strict_types=1);

namespace Modules\Berkas\Models;

use CodeIgniter\Model;

/**
 * Files uploaded in the registration form before it is saved (table upload_drafts, D-118).
 * draft_token holds the sha256 of the form's draft token, never the token itself.
 */
class UploadDraftModel extends Model
{
    protected $table         = 'upload_drafts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $updatedField  = '';
    protected $allowedFields = [
        'draft_token', 'document_type_id', 'file_path', 'original_name', 'mime', 'size_bytes', 'expires_at',
    ];

    /**
     * Drafts of one form that have not expired, keyed by document type id (the newest wins).
     *
     * @return array<int, array<string, mixed>>
     */
    public function forToken(string $tokenHash): array
    {
        $rows = $this->where('draft_token', $tokenHash)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->orderBy('id', 'ASC')
            ->findAll();
        $out = [];

        foreach ($rows as $row) {
            $out[(int) $row['document_type_id']] = $row;
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function expired(?string $now = null): array
    {
        return $this->where('expires_at <=', $now ?? date('Y-m-d H:i:s'))->findAll();
    }
}
