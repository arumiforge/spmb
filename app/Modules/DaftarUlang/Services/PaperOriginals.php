<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Services;

use CodeIgniter\I18n\Time;
use DomainException;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Models\StudentDocumentModel;
use Modules\DaftarUlang\Models\ReregistrationDocumentModel;
use Modules\DaftarUlang\Models\ReregistrationModel;
use Modules\Pendaftaran\Services\RegistrationStatus;

/**
 * Paper originals at re-registration (Berkas Asli tab, D-127, D-160): one row per active document type of
 * Daftar Berkas. Staff record that the original was received ("Terima"), handed back after checking
 * ("Kembalikan"), clear a wrong record with a reason ("Batalkan catatan") and keep a short note. What the Berkas
 * module knows (upload status, paper received at registration) is shown as information only.
 *
 * registrations.administration_status is "lengkap" when every required active type has a received original,
 * else "belum_lengkap" (recomputed after each change; "ditutup" is left alone). The first original received
 * starts a re-registration that is still "belum". Each change is audited on reregistration_documents.
 */
final class PaperOriginals
{
    private readonly ReregistrationDocumentModel $originals;
    private readonly ReregistrationService $service;

    public function __construct(?ReregistrationService $service = null)
    {
        $this->originals = model(ReregistrationDocumentModel::class, false);
        $this->service   = $service ?? new ReregistrationService();
    }

    /**
     * Rows for the Berkas Asli tab, in Daftar Berkas order.
     *
     * @return list<array<string, mixed>>
     */
    public function rows(int $registrationId): array
    {
        helper('ui');
        $types     = model(DocumentTypeModel::class, false)->active();
        $documents = model(StudentDocumentModel::class, false)->forRegistration($registrationId);
        $originals = $this->originals->forRegistration($registrationId);
        $users     = self::names([
            ...array_column($originals, 'received_by'),
            ...array_column($originals, 'returned_by'),
            ...array_column($documents, 'received_by'),
        ]);
        $who = static fn (mixed $at, mixed $by): ?array => $at === null ? null : [
            'at' => tanggal_indo((string) $at, true),
            'by' => $by === null ? null : ($users[(int) $by] ?? null),
        ];
        $out = [];

        foreach ($types as $type) {
            $id       = (int) $type['id'];
            $document = $documents[$id] ?? null;
            $original = $originals[$id] ?? null;

            $out[] = [
                'typeId'   => $id,
                'name'     => (string) $type['name'],
                'required' => (int) $type['is_required'] === 1,
                'paper'    => DocumentTypeModel::isPaper($type),
                'berkas'   => [
                    'status'   => (string) ($document['status'] ?? 'belum'),
                    'received' => $document === null ? null : $who($document['received_at'] ?? null, $document['received_by'] ?? null),
                ],
                'received' => $original === null ? null : $who($original['received_at'], $original['received_by']),
                'returned' => $original === null ? null : $who($original['returned_at'], $original['returned_by']),
                'note'     => $original === null || $original['note'] === null ? '' : (string) $original['note'],
                'recorded' => $original !== null,
            ];
        }

        return $out;
    }

    /**
     * Names of the required active types whose original has not been received.
     *
     * @return list<string>
     */
    public function missingRequired(int $registrationId): array
    {
        $originals = $this->originals->forRegistration($registrationId);
        $missing   = [];

        foreach (model(DocumentTypeModel::class, false)->active() as $type) {
            if ((int) $type['is_required'] === 1 && ($originals[(int) $type['id']]['received_at'] ?? null) === null) {
                $missing[] = (string) $type['name'];
            }
        }

        return $missing;
    }

    /**
     * "Terima": the original was received now. Starts a re-registration that is still "belum".
     *
     * @throws DomainException
     */
    public function receive(int $registrationId, int $typeId, int $by): void
    {
        $type = $this->prepare($registrationId, $typeId);

        $this->service->atomically(function () use ($registrationId, $type, $by): void {
            $this->assertOpen($this->service->lock($registrationId));
            $row = $this->lockOriginal($registrationId, (int) $type['id']);

            if ($row !== null && $row['received_at'] !== null) {
                throw new DomainException(lang('DaftarUlang.originals.alreadyReceived', [$type['name']]));
            }

            $changes = ['received_at' => Time::now()->toDateTimeString(), 'received_by' => $by, 'returned_at' => null, 'returned_by' => null];
            $id      = $this->write($registrationId, (int) $type['id'], $row, $changes);
            service('audit')->log('reregistration_document_received', 'reregistration_documents', $id, ['received_at' => null], ['received_at' => $changes['received_at'], 'document_type_id' => (int) $type['id']], (string) $type['name'], $by);
            $this->service->startIfNew($registrationId, $by);
            $this->recompute($registrationId, $by);
        });
    }

    /**
     * "Kembalikan": the original was handed back to the family (only after it was received).
     *
     * @throws DomainException
     */
    public function giveBack(int $registrationId, int $typeId, int $by): void
    {
        $type = $this->prepare($registrationId, $typeId);

        $this->service->atomically(function () use ($registrationId, $type, $by): void {
            $this->assertOpen($this->service->lock($registrationId));
            $row = $this->lockOriginal($registrationId, (int) $type['id']);

            if ($row === null || $row['received_at'] === null) {
                throw new DomainException(lang('DaftarUlang.originals.notReceived', [$type['name']]));
            }

            if ($row['returned_at'] !== null) {
                throw new DomainException(lang('DaftarUlang.originals.alreadyReturned', [$type['name']]));
            }

            $now = Time::now()->toDateTimeString();
            $this->write($registrationId, (int) $type['id'], $row, ['returned_at' => $now, 'returned_by' => $by]);
            service('audit')->log('reregistration_document_returned', 'reregistration_documents', (int) $row['id'], ['returned_at' => null], ['returned_at' => $now, 'document_type_id' => (int) $type['id']], (string) $type['name'], $by);
        });
    }

    /**
     * "Batalkan catatan": removes the record of this original (received, returned and note), with a reason.
     *
     * @throws DomainException
     */
    public function clear(int $registrationId, int $typeId, string $reason, int $by): void
    {
        $reason = trim($reason);
        $error  = ReregistrationService::checkReason($reason);

        if ($error !== null) {
            throw new DomainException($error);
        }

        $type = $this->prepare($registrationId, $typeId);

        $this->service->atomically(function () use ($registrationId, $type, $reason, $by): void {
            $this->assertOpen($this->service->lock($registrationId));
            $row = $this->lockOriginal($registrationId, (int) $type['id']);

            if ($row === null) {
                throw new DomainException(lang('DaftarUlang.originals.nothingToClear', [$type['name']]));
            }

            $this->originals->delete((int) $row['id']);
            service('audit')->log(
                'reregistration_document_cleared',
                'reregistration_documents',
                (int) $row['id'],
                ['document_type_id' => (int) $type['id'], 'received_at' => $row['received_at'], 'returned_at' => $row['returned_at'], 'note' => $row['note']],
                ['received_at' => null, 'returned_at' => null, 'note' => null],
                mb_substr($type['name'] . ': ' . $reason, 0, 255),
                $by,
            );
            $this->recompute($registrationId, $by);
        });
    }

    /**
     * Saves the note of one original (empty removes it). Returns false when nothing changed.
     *
     * @throws DomainException
     */
    public function saveNote(int $registrationId, int $typeId, string $note, int $by): bool
    {
        $note = trim(preg_replace('/\s+/u', ' ', $note) ?? '');

        if (mb_strlen($note) > ReregistrationDocumentModel::NOTE_MAX) {
            throw new DomainException(lang('DaftarUlang.originals.noteTooLong', [ReregistrationDocumentModel::NOTE_MAX]));
        }

        $type = $this->prepare($registrationId, $typeId);

        return $this->service->atomically(function () use ($registrationId, $type, $note, $by): bool {
            $this->assertOpen($this->service->lock($registrationId));
            $row = $this->lockOriginal($registrationId, (int) $type['id']);
            $old = $row === null || $row['note'] === null ? '' : (string) $row['note'];

            if ($old === $note) {
                return false;
            }

            $id = $this->write($registrationId, (int) $type['id'], $row, ['note' => $note === '' ? null : $note]);
            service('audit')->log('updated', 'reregistration_documents', $id, ['note' => $row['note'] ?? null], ['note' => $note === '' ? null : $note], (string) $type['name'], $by);

            return true;
        });
    }

    /**
     * Sets administration_status from the received originals ("ditutup" stays).
     */
    public function recompute(int $registrationId, ?int $by = null): void
    {
        $current = db_connect()->table('registrations')->select('administration_status')->where('id', $registrationId)->get()->getRowArray();

        if ($current === null || $current['administration_status'] === 'ditutup') {
            return;
        }

        $value = $this->missingRequired($registrationId) === [] ? 'lengkap' : 'belum_lengkap';
        (new RegistrationStatus())->change($registrationId, 'administration_status', $value, null, $by);
    }

    /**
     * Checks the registration and the type before any write.
     *
     * @return array<string, mixed> the active document type
     *
     * @throws DomainException
     */
    private function prepare(int $registrationId, int $typeId): array
    {
        ReregistrationService::eligibleRegistration($registrationId);
        $type = model(DocumentTypeModel::class, false)->find($typeId);

        if (! is_array($type) || (int) $type['is_active'] !== 1) {
            throw new DomainException(lang('DaftarUlang.originals.unknownType'));
        }

        return $type;
    }

    /**
     * Originals can be recorded while the re-registration is not withdrawn or cancelled.
     *
     * @param array<string, mixed> $reregistration locked reregistrations row
     */
    private function assertOpen(array $reregistration): void
    {
        if (in_array($reregistration['status'], [ReregistrationModel::MUNDUR, ReregistrationModel::BATAL], true)) {
            throw new DomainException(lang('DaftarUlang.originals.stopped'));
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lockOriginal(int $registrationId, int $typeId): ?array
    {
        $db    = db_connect();
        $table = $db->prefixTable('reregistration_documents');
        $row   = $db->query("SELECT * FROM {$table} WHERE registration_id = ? AND document_type_id = ? FOR UPDATE", [$registrationId, $typeId])->getRowArray();

        return $row ?: null;
    }

    /**
     * Inserts or updates the row of one original; returns its id.
     *
     * @param array<string, mixed>|null $row
     * @param array<string, mixed>      $changes
     */
    private function write(int $registrationId, int $typeId, ?array $row, array $changes): int
    {
        if ($row === null) {
            return (int) $this->originals->insert(['registration_id' => $registrationId, 'document_type_id' => $typeId] + $changes);
        }

        $this->originals->update((int) $row['id'], $changes);

        return (int) $row['id'];
    }

    /**
     * Full names (or usernames) of staff by id.
     *
     * @param list<mixed> $ids
     *
     * @return array<int, string>
     */
    public static function names(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return [];
        }

        $out = [];

        foreach (db_connect()->table('users')->select('id, username, full_name')->whereIn('id', $ids)->get()->getResultArray() as $user) {
            $name                   = trim((string) ($user['full_name'] ?? ''));
            $out[(int) $user['id']] = $name !== '' ? $name : (string) $user['username'];
        }

        return $out;
    }
}
