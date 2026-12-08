<?php

declare(strict_types=1);

namespace Modules\Berkas\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Every file handed in for a student document; the newest is student_documents.current_version_id.
 * Files live under writable/uploads/berkas/, never in public/.
 */
class CreateStudentDocumentVersions extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'student_document_id' => ['type' => 'INT', 'unsigned' => true],
            'file_path'           => ['type' => 'VARCHAR', 'constraint' => 255, 'comment' => 'relative to writable/uploads/berkas'],
            'original_name'       => ['type' => 'VARCHAR', 'constraint' => 200],
            'mime'                => ['type' => 'VARCHAR', 'constraint' => 100],
            'size_bytes'          => ['type' => 'INT', 'unsigned' => true],
            'sha256'              => ['type' => 'CHAR', 'constraint' => 64, 'null' => true, 'comment' => 'null only when the file was missing at the move from applicant_documents'],
            'uploaded_by'         => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'staff user; null = applicant'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('student_document_id');
        $this->forge->addForeignKey('student_document_id', 'student_documents', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('uploaded_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('student_document_versions');

        $this->forge->addForeignKey('current_version_id', 'student_document_versions', 'id', 'CASCADE', 'SET NULL', 'student_documents_current_version');
        $this->forge->processIndexes('student_documents');
    }

    public function down(): void
    {
        $this->forge->dropForeignKey('student_documents', 'student_documents_current_version');
        $this->forge->dropTable('student_document_versions', true);
    }
}
