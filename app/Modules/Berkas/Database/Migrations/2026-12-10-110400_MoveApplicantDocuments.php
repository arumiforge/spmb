<?php

declare(strict_types=1);

namespace Modules\Berkas\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Moves applicant_documents into student_documents and student_document_versions (overhaul plan 2.9
 * step 5). Rows are grouped by applicant and document type: the document keeps the id of the current
 * (not soft-deleted) row, or of the newest row when all were replaced; every row with a file becomes a
 * version, oldest first, and the current row's file is the current version.
 *
 * Status: pending → diunggah, valid → diterima, invalid → perlu_diperbaiki, to_follow → belum.
 * Registrations kept the applicants' ids, so registration_id = student_id = applicant_id.
 */
class MoveApplicantDocuments extends Migration
{
    public const STATUS_MAP = [
        'pending'   => 'diunggah',
        'valid'     => 'diterima',
        'invalid'   => 'perlu_diperbaiki',
        'to_follow' => 'belum',
    ];

    public function up(): void
    {
        if (! $this->db->tableExists('applicant_documents')) {
            return;
        }

        $groups = [];

        foreach ($this->db->table('applicant_documents')->orderBy('id', 'ASC')->get()->getResultArray() as $row) {
            $groups[$row['applicant_id'] . ':' . $row['document_type_id']][] = $row;
        }

        $root = WRITEPATH . 'uploads/berkas/';

        $this->db->transStart();

        foreach ($groups as $rows) {
            $current = null;

            foreach ($rows as $row) {
                if ($row['deleted_at'] === null) {
                    $current = $row;
                }
            }

            $current ??= $rows[array_key_last($rows)];
            $docId     = (int) $current['id'];

            $this->db->table('student_documents')->insert([
                'id'               => $docId,
                'registration_id'  => (int) $current['applicant_id'],
                'student_id'       => (int) $current['applicant_id'],
                'document_type_id' => (int) $current['document_type_id'],
                'status'           => self::STATUS_MAP[$current['status']] ?? 'belum',
                'verified_by'      => $current['verified_by'],
                'verified_at'      => $current['verified_at'],
                'note'             => $current['note'],
                'created_at'       => $rows[0]['created_at'],
                'updated_at'       => $current['updated_at'],
            ]);

            $currentVersion = null;

            foreach ($rows as $row) {
                if ($row['file_path'] === null || $row['file_path'] === '') {
                    continue;
                }

                $file = $root . $row['file_path'];
                $this->db->table('student_document_versions')->insert([
                    'student_document_id' => $docId,
                    'file_path'           => $row['file_path'],
                    'original_name'       => mb_substr((string) ($row['original_name'] ?? basename((string) $row['file_path'])), 0, 200),
                    'mime'                => (string) ($row['mime'] ?? 'application/octet-stream'),
                    'size_bytes'          => (int) ($row['size_bytes'] ?? 0),
                    'sha256'              => is_file($file) ? hash_file('sha256', $file) : null,
                    'uploaded_by'         => $row['uploaded_by'],
                    'created_at'          => $row['created_at'],
                ]);

                if ($row === $current) {
                    $currentVersion = (int) $this->db->insertID();
                }
            }

            if ($currentVersion !== null) {
                $this->db->table('student_documents')->where('id', $docId)->update(['current_version_id' => $currentVersion]);
            }
        }

        $this->db->transComplete();

        $next = (int) ($this->db->table('student_documents')->selectMax('id')->get()->getRow()->id ?? 0) + 1;
        $this->db->query('ALTER TABLE ' . $this->db->escapeIdentifiers($this->db->prefixTable('student_documents')) . ' AUTO_INCREMENT = ' . $next);
    }

    public function down(): void
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        try {
            $this->db->table('student_document_versions')->truncate();
            $this->db->table('student_documents')->truncate();
        } finally {
            $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
        }
    }
}
