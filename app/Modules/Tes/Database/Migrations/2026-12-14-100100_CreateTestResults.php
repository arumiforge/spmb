<?php

declare(strict_types=1);

namespace Modules\Tes\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * One result per registration and component (D-123): draft → approved → published, with a version number that
 * grows on every change (history in test_result_versions). Owned by the coordinator (stage 12).
 */
class CreateTestResults extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'registration_id' => ['type' => 'INT', 'unsigned' => true],
            'component_id'    => ['type' => 'INT', 'unsigned' => true],
            'session_id'      => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'roster the value was entered from'],
            'score'           => ['type' => 'DECIMAL', 'constraint' => '6,2', 'null' => true],
            'grade'           => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'note'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'draft', 'comment' => 'draft | approved | published'],
            'version'         => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 1],
            'entered_by'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_by'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_at'     => ['type' => 'DATETIME', 'null' => true],
            'published_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['registration_id', 'component_id']);
        $this->forge->addKey(['session_id', 'status']);
        $this->forge->addKey('status');
        $this->forge->addForeignKey('registration_id', 'registrations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('component_id', 'test_components', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('session_id', 'test_sessions', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('entered_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('approved_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('test_results');
    }

    public function down(): void
    {
        $this->forge->dropTable('test_results', true);
    }
}
