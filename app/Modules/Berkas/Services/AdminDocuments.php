<?php

declare(strict_types=1);

namespace Modules\Berkas\Services;

use CodeIgniter\Shield\Entities\User;
use Modules\Berkas\Models\DocumentTypeModel;

/**
 * Documents of one registration for staff pages (overhaul stage 8): the `documents` prop of the
 * registration detail page, typed as `AdminDocument` in app/Modules/Pendaftaran/Pages/Admin/types.ts and
 * drawn by Berkas/Pages/components/DocumentsPanel.tsx.
 *
 * One entry per active document type (PanelData::rows). The links are filled only when the user has the
 * permission and the state allows the action:
 *
 * - review  (pendaftar.verifikasi): an upload has a file and is waiting or was checked (a verdict may change);
 * - receive (pendaftar.verifikasi): a paper type not received yet and not accepted in an earlier
 *   registration of the same student (never asked again, D-118);
 * - upload  (pendaftar.edit): an upload type, staff upload on the applicant's behalf.
 *
 * Nothing can be changed on a cancelled registration.
 */
final class AdminDocuments
{
    /**
     * @param array<string, mixed> $registration registrations row joined with its student (RegistrationModel::withStudent)
     * @param User                 $user         the signed-in staff user (decides the links)
     *
     * @return list<array<string, mixed>>
     */
    public static function forRegistration(array $registration, User $user): array
    {
        if (! service('modules')->isEnabled('Berkas')) {
            return [];
        }

        helper('ui');

        $rows      = PanelData::rows($registration);
        $docs      = array_values(array_filter(array_column($rows, 'doc')));
        $staff     = PanelData::staffNames([...array_column($docs, 'uploaded_by'), ...array_column($docs, 'received_by')]);
        $versions  = self::versionCounts(array_map(static fn (array $doc): int => (int) $doc['id'], $docs));
        $open      = ($registration['status'] ?? '') !== 'cancelled';
        $canReview = $open && $user->can('pendaftar.verifikasi');
        $canUpload = $open && $user->can('pendaftar.edit');
        $out       = [];

        foreach ($rows as $item) {
            $type   = $item['type'];
            $doc    = $item['doc'];
            $paper  = DocumentTypeModel::isPaper($type);
            $before = $item['accepted_before'];
            $file   = ! $paper && $doc !== null ? self::file($doc, $staff) : null;
            // Accepted in an earlier registration: shown as accepted, unless a new upload is here to check.
            $status   = $before && $file === null ? 'diterima' : (string) ($doc['status'] ?? 'belum');
            $received = $paper && ! empty($doc['received_at']);
            $note     = trim((string) ($doc['note'] ?? ''));
            $id       = $doc === null ? null : (int) $doc['id'];

            $out[] = [
                'key'  => (string) $type['id'],
                'id'   => $id,
                'type' => [
                    'id'       => (int) $type['id'],
                    'code'     => (string) $type['code'],
                    'name'     => (string) $type['name'],
                    'kind'     => $paper ? 'paper' : 'upload',
                    'required' => (bool) $type['is_required'],
                    'accept'   => $paper ? '' : DocumentTypeModel::acceptOf($type),
                    'formats'  => $paper ? '' : DocumentTypeModel::formatLabel($type),
                    'maxBytes' => (int) $type['max_size_kb'] * 1024,
                    'maxLabel' => DocumentStorage::sizeLabel((int) $type['max_size_kb']),
                ],
                'due'            => $item['due'],
                'status'         => $status,
                'statusLabel'    => lang('Status.document.' . $status),
                'acceptedBefore' => $before,
                'file'           => $file,
                'versions'       => $id === null ? 0 : ($versions[$id] ?? 0),
                'note'           => $note === '' ? null : $note,
                'verifiedBy'     => $item['verifier'],
                'verifiedAt'     => empty($doc['verified_at']) ? null : tanggal_indo((string) $doc['verified_at'], true),
                'receivedAt'     => $received ? tanggal_indo(substr((string) $doc['received_at'], 0, 10)) : null,
                'receivedBy'     => $received && $doc['received_by'] !== null ? ($staff[(int) $doc['received_by']] ?? null) : null,
                'receiptNote'    => $received && trim((string) $doc['receipt_note']) !== '' ? (string) $doc['receipt_note'] : null,
                'links'          => [
                    'review' => $canReview && $file !== null && $status !== 'belum'
                        ? url_to('berkas.periksa', $id)
                        : null,
                    'receive' => $canReview && $paper && ! $received && ! $before && $status !== 'diterima'
                        ? url_to('berkas.terima-kertas', (int) $registration['id'], (int) $type['id'])
                        : null,
                    'upload' => $canUpload && ! $paper
                        ? url_to('berkas.unggah-petugas', (int) $registration['id'], (int) $type['id'])
                        : null,
                ],
            ];
        }

        return $out;
    }

    /**
     * The current file of an upload for the viewer, or null when there is none (or it is a moved file
     * that could not be read).
     *
     * @param array<string, mixed> $doc   student document with its current file (StudentDocumentModel::withFile)
     * @param array<int, string>   $staff staff names by id
     *
     * @return array<string, mixed>|null
     */
    public static function file(array $doc, array $staff = []): ?array
    {
        if ($doc['current_version_id'] === null || ($doc['file_path'] ?? null) === null) {
            return null;
        }

        $mime = self::mime($doc);

        return [
            'name'       => (string) ($doc['original_name'] ?? ''),
            'mime'       => $mime,
            'size'       => DocumentStorage::bytesLabel((int) $doc['size_bytes']),
            'uploadedAt' => empty($doc['uploaded_at']) ? '' : tanggal_indo((string) $doc['uploaded_at'], true),
            'uploadedBy' => $doc['uploaded_by'] === null ? null : ($staff[(int) $doc['uploaded_by']] ?? lang('Berkas.staffUnknown')),
            'url'        => url_to('berkas.lihat', (int) $doc['id']),
            'isImage'    => str_starts_with($mime, 'image/'),
            'isPdf'      => $mime === 'application/pdf',
        ];
    }

    /**
     * The content type a stored file is sent with: images are stored as JPEG and documents as PDF
     * (DocumentStorage::store), so only those two (and PNG from moved files) are trusted.
     *
     * @param array<string, mixed> $file a version row or a document with its current file (mime, file_path)
     */
    public static function mime(array $file): string
    {
        $mime = (string) ($file['mime'] ?? '');

        if (in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true)) {
            return $mime;
        }

        return str_ends_with((string) ($file['file_path'] ?? ''), '.pdf') ? 'application/pdf' : 'image/jpeg';
    }

    /**
     * Number of stored versions per student document id.
     *
     * @param list<int> $ids
     *
     * @return array<int, int>
     */
    private static function versionCounts(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = db_connect()->table('student_document_versions')
            ->select('student_document_id, COUNT(*) AS total')
            ->whereIn('student_document_id', $ids)
            ->groupBy('student_document_id')
            ->get()->getResultArray();

        $out = [];

        foreach ($rows as $row) {
            $out[(int) $row['student_document_id']] = (int) $row['total'];
        }

        return $out;
    }
}
