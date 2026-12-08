<?php

declare(strict_types=1);

namespace Modules\Berkas\Services;

use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Models\StudentDocumentModel;
use Modules\Berkas\Models\StudentDocumentVersionModel;
use Throwable;

/**
 * Document actions for applicants and staff (D-118): upload (or replace) a file, check it, and record
 * that a paper document was received. Every change is audited on student_documents (document_uploaded,
 * document_verified, document_received) and the registration's document status is recomputed
 * afterwards (DocumentStatus::refresh).
 */
class DocumentService
{
    /**
     * Results of a check by the committee.
     */
    public const VERDICTS = ['diterima', 'ditolak', 'perlu_diperbaiki'];

    private readonly StudentDocumentModel $documents;
    private readonly StudentDocumentVersionModel $versions;

    public function __construct(
        private readonly DocumentStorage $storage = new DocumentStorage(),
        ?StudentDocumentModel $documents = null,
        ?StudentDocumentVersionModel $versions = null,
    ) {
        $this->documents = $documents ?? model(StudentDocumentModel::class, false);
        $this->versions  = $versions ?? model(StudentDocumentVersionModel::class, false);
    }

    public function storage(): DocumentStorage
    {
        return $this->storage;
    }

    /**
     * Stores a file for one document type as the new current version (status diunggah).
     *
     * @param array<string, mixed> $registration registrations row (id, student_id, status, registration_number)
     * @param array<string, mixed> $type         document_types row
     * @param int|null             $staffId      staff user, or null for the applicant
     *
     * @return array<string, mixed> the student document with its current file
     *
     * @throws UploadRejected
     */
    public function upload(array $registration, array $type, string $tmpPath, string $clientName, ?int $staffId): array
    {
        $current = $this->documents->of((int) $registration['id'], (int) $type['id']);

        if ($staffId === null) {
            $this->assertApplicantMayChange($registration, $current);
        }

        $stored = $this->storage->store($tmpPath, $clientName, $type);

        try {
            $id = $this->addVersion($registration, $type, $current, $stored, $staffId);
        } catch (Throwable $e) {
            $this->storage->delete($stored['file_path']);

            throw $e;
        }

        DocumentStatus::refresh((int) $registration['id']);

        return $this->documents->findWithFile($id) ?? [];
    }

    /**
     * Makes an already stored file (an upload draft) the current version of a document.
     *
     * @param array<string, mixed>                                                           $registration
     * @param array<string, mixed>                                                           $type
     * @param array{file_path: string, original_name: string, mime: string, size_bytes: int} $stored
     *
     * @return array<string, mixed>
     */
    public function adopt(array $registration, array $type, array $stored, ?int $staffId): array
    {
        $current = $this->documents->of((int) $registration['id'], (int) $type['id']);
        $id      = $this->addVersion($registration, $type, $current, $stored, $staffId);

        DocumentStatus::refresh((int) $registration['id']);

        return $this->documents->findWithFile($id) ?? [];
    }

    /**
     * The committee's check of an uploaded document: diterima, ditolak or perlu_diperbaiki (the last
     * two need a note telling the applicant what to do).
     *
     * @param array<string, mixed> $document student_documents row
     *
     * @return array<string, mixed>
     *
     * @throws UploadRejected
     */
    public function verify(array $document, string $status, string $note, int $staffId): array
    {
        $note = trim($note);

        if (! in_array($status, self::VERDICTS, true) || $document['current_version_id'] === null) {
            throw new UploadRejected(lang('Berkas.errCannotVerify'));
        }

        if ($status !== 'diterima' && $note === '') {
            throw new UploadRejected(lang('Berkas.errNoteRequired'));
        }

        $changes = [
            'status'      => $status,
            'note'        => $note === '' ? null : mb_substr($note, 0, 255),
            'verified_by' => $staffId,
            'verified_at' => date('Y-m-d H:i:s'),
        ];

        $this->save((int) $document['id'], $document, $changes, 'document_verified', lang('Status.document.' . $status), $staffId);
        DocumentStatus::refresh((int) $document['registration_id']);

        return $this->documents->findWithFile((int) $document['id']) ?? ($changes + $document);
    }

    /**
     * Records that the school received a paper document (date, officer, note). Nothing changes when
     * it was already received.
     *
     * @param array<string, mixed> $registration
     * @param array<string, mixed> $type
     *
     * @return array<string, mixed>
     *
     * @throws UploadRejected
     */
    public function receivePaper(array $registration, array $type, int $staffId, ?string $note = null, ?string $receivedAt = null): array
    {
        if (! DocumentTypeModel::isPaper($type)) {
            throw new UploadRejected(lang('Berkas.errNotPaper'));
        }

        $document = $this->ensure($registration, $type);

        if ($document['received_at'] !== null) {
            return $document;
        }

        $now     = date('Y-m-d H:i:s');
        $note    = trim((string) $note);
        $changes = [
            'status'       => 'diterima',
            'received_at'  => $receivedAt ?? $now,
            'received_by'  => $staffId,
            'receipt_note' => $note === '' ? null : mb_substr($note, 0, 255),
            'verified_by'  => $staffId,
            'verified_at'  => $now,
        ];

        $this->save((int) $document['id'], $document, $changes, 'document_received', $this->describe($registration, $type), $staffId);
        DocumentStatus::refresh((int) $registration['id']);

        return $this->documents->findWithFile((int) $document['id']) ?? ($changes + $document);
    }

    /**
     * The document row of a registration and type, created (status belum) when missing.
     *
     * @param array<string, mixed> $registration
     * @param array<string, mixed> $type
     *
     * @return array<string, mixed>
     */
    public function ensure(array $registration, array $type): array
    {
        $current = $this->documents->of((int) $registration['id'], (int) $type['id']);

        if ($current !== null) {
            return $current;
        }

        $this->documents->allowCallbacks(false)->insert([
            'registration_id'  => (int) $registration['id'],
            'student_id'       => (int) $registration['student_id'],
            'document_type_id' => (int) $type['id'],
            'status'           => 'belum',
        ]);

        return $this->documents->of((int) $registration['id'], (int) $type['id']) ?? [];
    }

    /**
     * @param array<string, mixed>                                                           $registration
     * @param array<string, mixed>                                                           $type
     * @param array<string, mixed>|null                                                      $current
     * @param array{file_path: string, original_name: string, mime: string, size_bytes: int} $stored
     */
    private function addVersion(array $registration, array $type, ?array $current, array $stored, ?int $staffId): int
    {
        $db = $this->documents->db;
        $db->transException(true)->transStart();

        $document = $current ?? $this->ensure($registration, $type);
        $id       = (int) $document['id'];
        $full     = $this->storage->root() . $stored['file_path'];

        $this->versions->insert([
            'student_document_id' => $id,
            'file_path'           => $stored['file_path'],
            'original_name'       => mb_substr($stored['original_name'], 0, 200),
            'mime'                => $stored['mime'],
            'size_bytes'          => $stored['size_bytes'],
            'sha256'              => is_file($full) ? hash_file('sha256', $full) : null,
            'uploaded_by'         => $staffId,
        ]);

        $changes = [
            'status'             => 'diunggah',
            'current_version_id' => (int) $this->versions->getInsertID(),
            'note'               => null,
            'verified_by'        => null,
            'verified_at'        => null,
        ];
        $this->save($id, $document, $changes, $current !== null && $current['current_version_id'] !== null ? 'document_replaced' : 'document_uploaded', $this->describe($registration, $type), $staffId);

        $db->transComplete();
        $db->transException(false);

        return $id;
    }

    /**
     * @param array<string, mixed> $before
     * @param array<string, mixed> $changes
     */
    private function save(int $id, array $before, array $changes, string $event, string $description, ?int $staffId): void
    {
        $this->documents->allowCallbacks(false)->update($id, $changes);
        [$old, $new] = service('audit')->diff($before, $changes);
        service('audit')->log($event, 'student_documents', $id, $old, $new, $description, $staffId);
    }

    /**
     * Applicants may not change a document the committee already accepted, nor anything once their
     * registration is cancelled.
     *
     * @param array<string, mixed>      $registration
     * @param array<string, mixed>|null $current
     *
     * @throws UploadRejected
     */
    private function assertApplicantMayChange(array $registration, ?array $current): void
    {
        if (($registration['status'] ?? '') === 'cancelled') {
            throw new UploadRejected(lang('Berkas.errCancelled'));
        }

        if ($current !== null && $current['status'] === 'diterima') {
            throw new UploadRejected(lang('Berkas.errAlreadyValid'));
        }
    }

    /**
     * @param array<string, mixed> $registration
     * @param array<string, mixed> $type
     */
    private function describe(array $registration, array $type): string
    {
        return $type['name'] . ' — ' . ($registration['registration_number'] ?? ('#' . $registration['id']));
    }
}
