<?php

declare(strict_types=1);

namespace Modules\Tes\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Test components per academic year (D-123, overhaul stage 12): a score with min/max and an optional weight, or a
 * grade from a list. Owned by the coordinator.
 */
class CreateTestComponents extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'academic_year_id' => ['type' => 'INT', 'unsigned' => true],
            'code'             => ['type' => 'VARCHAR', 'constraint' => 30],
            'name'             => ['type' => 'VARCHAR', 'constraint' => 80],
            'kind'             => ['type' => 'VARCHAR', 'constraint' => 6, 'default' => 'score', 'comment' => 'score | grade'],
            'min_score'        => ['type' => 'DECIMAL', 'constraint' => '6,2', 'null' => true],
            'max_score'        => ['type' => 'DECIMAL', 'constraint' => '6,2', 'null' => true],
            'weight'           => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true, 'comment' => 'NULL = not in the weighted total'],
            'grade_options'    => ['type' => 'JSON', 'null' => true],
            'sort_order'       => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
            'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['academic_year_id', 'code']);
        $this->forge->addForeignKey('academic_year_id', 'academic_years', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('test_components');
    }

    public function down(): void
    {
        $this->forge->dropTable('test_components', true);
    }
}
