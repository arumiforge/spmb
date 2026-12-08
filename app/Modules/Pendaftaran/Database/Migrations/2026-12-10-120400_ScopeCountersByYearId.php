<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Registration number counters are kept per academic year id (scope "year:<id>", D-117) instead of
 * the year's text ("2027/2028"); the scope "all" (numbers that never restart) stays as it is.
 */
class ScopeCountersByYearId extends Migration
{
    public function up(): void
    {
        $this->forge->modifyColumn('registration_counters', [
            'scope' => ['name' => 'scope', 'type' => 'VARCHAR', 'constraint' => 40, 'null' => false],
        ]);

        foreach ($this->db->table('academic_years')->get()->getResultArray() as $year) {
            $this->db->table('registration_counters')->where('scope', $year['code'])->update(['scope' => 'year:' . $year['id']]);
        }
    }

    public function down(): void
    {
        foreach ($this->db->table('academic_years')->get()->getResultArray() as $year) {
            $this->db->table('registration_counters')->where('scope', 'year:' . $year['id'])->update(['scope' => $year['code']]);
        }

        $this->db->table('registration_counters')->like('scope', 'year:', 'after')->delete();
        $this->forge->modifyColumn('registration_counters', [
            'scope' => ['name' => 'scope', 'type' => 'VARCHAR', 'constraint' => 30, 'null' => false],
        ]);
    }
}
