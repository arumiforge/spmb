<?php

declare(strict_types=1);

namespace Modules\Berkas\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * One row per registration and document type (D-118): its status, the current file version and, for a
 * paper document, when and by whom it was received. Replaces applicant_documents (same ids).
 * current_version_id gets its foreign key with student_document_versions.
 */
class CreateStudentDocuments extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'registration_id'    => ['type' => 'INT', 'unsigned' => true],
            'student_id'         => ['type' => 'INT', 'unsigned' => true],
            'document_type_id'   => ['type' => 'INT', 'unsigned' => true],
            'status'             => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'belum', 'comment' => 'belum | diunggah | diterima | ditolak | perlu_diperbaiki'],
            'current_version_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'received_at'        => ['type' => 'DATETIME', 'null' => true, 'comment' => 'paper document received'],
            'received_by'        => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'receipt_note'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'verified_by'        => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'verified_at'        => ['type' => 'DATETIME', 'null' => true],
            'note'               => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'comment' => 'reason shown to the applicant'],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['registration_id', 'document_type_id'], 'student_documents_registration_type');
        $this->forge->addKey(['student_id', 'document_type_id']);
        $this->forge->addKey('status');
        $this->forge->addForeignKey('registration_id', 'registrations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('student_id', 'students', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('document_type_id', 'document_types', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('received_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('verified_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('student_documents');
    }

    public function down(): void
    {
        $this->forge->dropTable('student_documents', true);
    }
}
