<?php

declare(strict_types=1);

namespace Modules\Berkas\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Files uploaded in the registration form before the registration is saved (D-118), keyed by the
 * sha256 of the form's draft token. Removed after 24 hours by `php spark spmb:bersihkan-draf`.
 */
class CreateUploadDrafts extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'draft_token'      => ['type' => 'CHAR', 'constraint' => 64, 'comment' => 'sha256 of the form draft token'],
            'document_type_id' => ['type' => 'INT', 'unsigned' => true],
            'file_path'        => ['type' => 'VARCHAR', 'constraint' => 255, 'comment' => 'relative to writable/uploads/berkas'],
            'original_name'    => ['type' => 'VARCHAR', 'constraint' => 200],
            'mime'             => ['type' => 'VARCHAR', 'constraint' => 100],
            'size_bytes'       => ['type' => 'INT', 'unsigned' => true],
            'expires_at'       => ['type' => 'DATETIME'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('draft_token');
        $this->forge->addKey('expires_at');
        $this->forge->addForeignKey('document_type_id', 'document_types', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('upload_drafts');
    }

    public function down(): void
    {
        $this->forge->dropTable('upload_drafts', true);
    }
}
