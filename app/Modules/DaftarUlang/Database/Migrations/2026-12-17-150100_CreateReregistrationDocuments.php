<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Paper originals at re-registration (D-127, D-160): one row per registration and document type of Daftar Berkas,
 * with who received the original and when, and who returned it (originals that are only shown) and when.
 * A row exists only once something was recorded; a missing row means "not received". Owned by the coordinator
 * (overhaul stage 15).
 */
class CreateReregistrationDocuments extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'registration_id'  => ['type' => 'INT', 'unsigned' => true],
            'document_type_id' => ['type' => 'INT', 'unsigned' => true],
            'received_at'      => ['type' => 'DATETIME', 'null' => true],
            'received_by'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'returned_at'      => ['type' => 'DATETIME', 'null' => true],
            'returned_by'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'note'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['registration_id', 'document_type_id']);
        $this->forge->addForeignKey('registration_id', 'registrations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('document_type_id', 'document_types', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('received_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('returned_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('reregistration_documents');
    }

    public function down(): void
    {
        $this->forge->dropTable('reregistration_documents', true);
    }
}
