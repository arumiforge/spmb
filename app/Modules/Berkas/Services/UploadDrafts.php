<?php

declare(strict_types=1);

namespace Modules\Berkas\Services;

use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Models\UploadDraftModel;

/**
 * Files uploaded inside the registration form before the registration is saved (D-118). The form
 * holds a random draft token; only its sha256 is stored. When the registration is saved, attach()
 * turns the drafts into the registration's documents; drafts left behind expire after 24 hours and
 * are removed by `php spark spmb:bersihkan-draf`.
 */
class UploadDrafts
{
    public const LIFETIME = 86_400;

    private readonly UploadDraftModel $drafts;

    public function __construct(
        private readonly DocumentStorage $storage = new DocumentStorage(),
        ?UploadDraftModel $drafts = null,
    ) {
        $this->drafts = $drafts ?? model(UploadDraftModel::class, false);
    }

    /**
     * A new random draft token for a form (64 hex characters).
     */
    public static function newToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Stores a file for one in-form document type; an earlier draft of that type is removed.
     *
     * @param array<string, mixed> $type document_types row
     *
     * @return array<string, mixed> the upload_drafts row
     *
     * @throws UploadRejected
     */
    public function store(string $token, array $type, string $tmpPath, string $clientName): array
    {
        if (preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1 || ! (bool) ($type['in_form'] ?? false)) {
            throw new UploadRejected(lang('Berkas.errUploadFailed'));
        }

        $hash   = self::hash($token);
        $stored = $this->storage->store($tmpPath, $clientName, $type);

        foreach ($this->drafts->where('draft_token', $hash)->where('document_type_id', (int) $type['id'])->findAll() as $old) {
            $this->remove($old);
        }

        $id = (int) $this->drafts->insert([
            'draft_token'      => $hash,
            'document_type_id' => (int) $type['id'],
            'file_path'        => $stored['file_path'],
            'original_name'    => mb_substr($stored['original_name'], 0, 200),
            'mime'             => $stored['mime'],
            'size_bytes'       => $stored['size_bytes'],
            'expires_at'       => date('Y-m-d H:i:s', time() + self::LIFETIME),
        ]);

        return $this->drafts->find($id) ?? [];
    }

    /**
     * Drafts of a form that have not expired, keyed by document type id.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forToken(string $token): array
    {
        return $this->drafts->forToken(self::hash($token));
    }

    /**
     * Removes the form's draft of one document type (file and row). Returns the number removed.
     */
    public function discard(string $token, int $documentTypeId): int
    {
        $count = 0;

        foreach ($this->drafts->where('draft_token', self::hash($token))->where('document_type_id', $documentTypeId)->findAll() as $draft) {
            $this->remove($draft);
            $count++;
        }

        return $count;
    }

    /**
     * Ids of the in-form required types the form has no draft for (the registration is refused
     * while this list is not empty).
     *
     * @return list<array<string, mixed>> document_types rows
     */
    public function missing(string $token): array
    {
        $drafts  = $this->forToken($token);
        $missing = [];

        foreach (model(DocumentTypeModel::class, false)->active() as $type) {
            if ((bool) $type['in_form'] && (bool) $type['is_required'] && ! isset($drafts[(int) $type['id']])) {
                $missing[] = $type;
            }
        }

        return $missing;
    }

    /**
     * Turns the drafts of a form into the registration's documents (status diunggah) and removes
     * the drafts. Returns the number of documents attached.
     *
     * @param array<string, mixed> $registration registrations row
     */
    public function attach(string $token, array $registration, ?int $staffId = null, ?DocumentService $documents = null): int
    {
        $documents ??= new DocumentService($this->storage);
        $types = model(DocumentTypeModel::class, false);
        $count = 0;

        foreach ($this->forToken($token) as $typeId => $draft) {
            $type = $types->find($typeId);

            if ($type === null) {
                continue;
            }

            $documents->adopt($registration, $type, [
                'file_path'     => (string) $draft['file_path'],
                'original_name' => (string) $draft['original_name'],
                'mime'          => (string) $draft['mime'],
                'size_bytes'    => (int) $draft['size_bytes'],
            ], $staffId);
            $this->drafts->delete((int) $draft['id']);
            $count++;
        }

        return $count;
    }

    /**
     * Removes expired drafts and their files. Returns the number removed.
     */
    public function purgeExpired(?string $now = null): int
    {
        $count = 0;

        foreach ($this->drafts->expired($now) as $draft) {
            $this->remove($draft);
            $count++;
        }

        return $count;
    }

    /**
     * @param array<string, mixed> $draft
     */
    private function remove(array $draft): void
    {
        $this->storage->delete((string) $draft['file_path']);
        $this->drafts->delete((int) $draft['id']);
    }
}
