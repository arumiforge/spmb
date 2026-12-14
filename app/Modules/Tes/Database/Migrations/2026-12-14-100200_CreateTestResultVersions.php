<?php

declare(strict_types=1);

namespace Modules\Tes\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Insert-only history of test_results (D-123): one row per version (value or status change). Owned by the
 * coordinator (stage 12).
 */
class CreateTestResultVersions extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'test_result_id' => ['type' => 'INT', 'unsigned' => true],
            'version'        => ['type' => 'SMALLINT', 'unsigned' => true],
            'score'          => ['type' => 'DECIMAL', 'constraint' => '6,2', 'null' => true],
            'grade'          => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 10],
            'note'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'reason'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'comment' => 'why an approved value was reopened'],
            'changed_by'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['test_result_id', 'version']);
        $this->forge->addForeignKey('test_result_id', 'test_results', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('changed_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('test_result_versions');
    }

    public function down(): void
    {
        $this->forge->dropTable('test_result_versions', true);
    }
}
