<?php

declare(strict_types=1);

namespace Modules\Berkas\Services;

use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Models\StudentDocumentModel;

/**
 * Data for the document panels of a registration: one row per active document type with the
 * registration's document (and its current file), when it is due and who checked it.
 */
final class PanelData
{
    /**
     * @param array<string, mixed> $registration registrations row (id, student_id, method)
     *
     * @return list<array{type: array<string, mixed>, doc: array<string, mixed>|null, due: string, accepted_before: bool, verifier: string|null}>
     */
    public static function rows(array $registration): array
    {
        $documents = model(StudentDocumentModel::class, false);
        $types     = model(DocumentTypeModel::class, false)->active();
        $docs      = $documents->forRegistration((int) $registration['id']);
        $accepted  = $documents->acceptedTypesOfStudent((int) $registration['student_id']);
        $names     = self::staffNames([...array_column($docs, 'verified_by'), ...array_column($docs, 'received_by')]);
        $rows      = [];

        foreach ($types as $type) {
            $doc    = $docs[(int) $type['id']] ?? null;
            $rows[] = [
                'type'            => $type,
                'doc'             => $doc,
                'due'             => DocumentTypeModel::dueFor($type, (string) ($registration['method'] ?? 'mandiri')),
                'accepted_before' => ($doc['status'] ?? null) !== 'diterima' && in_array((int) $type['id'], $accepted, true),
                'verifier'        => $doc !== null && $doc['verified_by'] !== null ? ($names[(int) $doc['verified_by']] ?? null) : null,
            ];
        }

        return $rows;
    }

    /**
     * Display names of staff users.
     *
     * @param list<mixed> $ids
     *
     * @return array<int, string>
     */
    public static function staffNames(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return [];
        }

        $rows = db_connect()->table('users')->select('id, full_name, username')->whereIn('id', $ids)->get()->getResultArray();
        $out  = [];

        foreach ($rows as $row) {
            $out[(int) $row['id']] = (string) ($row['full_name'] ?: $row['username']);
        }

        return $out;
    }
}
