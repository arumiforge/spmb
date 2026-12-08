<?php

declare(strict_types=1);

namespace Modules\Tes\Database\Migrations;

use App\Database\Concerns\RepointsColumns;
use CodeIgniter\Database\Migration;

/**
 * test_sessions: academic_year (text) becomes academic_year_id, and wave_id points at
 * registration_waves (same ids as the old waves) — overhaul plan 2.4 and 2.9 step 6.
 */
class RepointTestSessions extends Migration
{
    use RepointsColumns;

    public function up(): void
    {
        $this->forge->addColumn('test_sessions', [
            'academic_year_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'id'],
        ]);

        foreach ($this->db->table('academic_years')->get()->getResultArray() as $year) {
            $this->db->table('test_sessions')->where('academic_year', $year['code'])->update(['academic_year_id' => (int) $year['id']]);
        }

        $current = $this->db->table('academic_years')->where('is_current', 1)->get()->getRowArray();

        if ($current !== null) {
            $this->db->table('test_sessions')->where('academic_year_id', null)->update(['academic_year_id' => (int) $current['id']]);
        }

        $this->dropIndexesOn('test_sessions', 'academic_year');
        $this->forge->dropColumn('test_sessions', 'academic_year');
        $this->forge->modifyColumn('test_sessions', [
            'academic_year_id' => ['name' => 'academic_year_id', 'type' => 'INT', 'unsigned' => true, 'null' => false],
        ]);
        $this->forge->addKey(['academic_year_id', 'test_date', 'starts_at']);
        $this->forge->addForeignKey('academic_year_id', 'academic_years', 'id', 'CASCADE', 'RESTRICT');

        $this->dropForeignKeysOn('test_sessions', 'wave_id');
        $this->forge->addForeignKey('wave_id', 'registration_waves', 'id', 'CASCADE', 'SET NULL');
        $this->forge->processIndexes('test_sessions');
    }

    public function down(): void
    {
        $this->forge->addColumn('test_sessions', [
            'academic_year' => ['type' => 'VARCHAR', 'constraint' => 9, 'null' => true, 'after' => 'id'],
        ]);

        foreach ($this->db->table('academic_years')->get()->getResultArray() as $year) {
            $this->db->table('test_sessions')->where('academic_year_id', $year['id'])->update(['academic_year' => $year['code']]);
        }

        $this->dropForeignKeysOn('test_sessions', 'academic_year_id');
        $this->dropIndexesOn('test_sessions', 'academic_year_id');
        $this->forge->dropColumn('test_sessions', 'academic_year_id');
        $this->forge->addKey(['academic_year', 'test_date', 'starts_at']);
        $this->dropForeignKeysOn('test_sessions', 'wave_id');
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        try {
            $this->forge->addForeignKey('wave_id', 'waves', 'id', 'CASCADE', 'SET NULL');
            $this->forge->processIndexes('test_sessions');
        } finally {
            $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
        }
    }
}
