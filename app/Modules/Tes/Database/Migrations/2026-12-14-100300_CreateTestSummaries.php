<?php

declare(strict_types=1);

namespace Modules\Tes\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Per-registration score summary (D-123): total, weighted total and a committee note. Kept by
 * Modules\Tes\Services\ScoreSummary; never decides admission by itself. Owned by the coordinator (stage 12).
 */
class CreateTestSummaries extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'registration_id' => ['type' => 'INT', 'unsigned' => true],
            'total'           => ['type' => 'DECIMAL', 'constraint' => '8,2', 'null' => true],
            'weighted_total'  => ['type' => 'DECIMAL', 'constraint' => '8,2', 'null' => true],
            'recommendation'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'draft', 'comment' => 'draft | approved | published'],
            'published_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('registration_id');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('registration_id', 'registrations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('test_summaries');
    }

    public function down(): void
    {
        $this->forge->dropTable('test_summaries', true);
    }
}
