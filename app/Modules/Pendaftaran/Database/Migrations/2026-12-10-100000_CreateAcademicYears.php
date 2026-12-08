<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Academic years (D-133, overhaul plan 2.2): replaces the setting Pendaftaran.academicYear and every
 * academic_year string column. Data move step 1 (plan 2.9): one row per year found in the old tables and
 * the setting; the setting's year is current and active, older years archived, later years draft.
 */
class CreateAcademicYears extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 9, 'comment' => 'e.g. 2027/2028'],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 40],
            'starts_on'  => ['type' => 'DATE', 'null' => true],
            'ends_on'    => ['type' => 'DATE', 'null' => true],
            'status'     => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'draft', 'comment' => 'draft | active | archived'],
            'is_current' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'comment' => 'exactly one row 1 (service rule)'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('academic_years');

        $this->fill();
    }

    public function down(): void
    {
        $this->forge->dropTable('academic_years', true);
    }

    /**
     * Step 1 of the data move: every academic year used so far, plus the configured one.
     */
    private function fill(): void
    {
        $current = self::validCode((string) setting('Pendaftaran.academicYear')) ?? self::defaultCode();
        $codes   = [$current];

        foreach (['applicants', 'waves', 'test_sessions'] as $table) {
            if (! $this->db->tableExists($table) || ! $this->db->fieldExists('academic_year', $table)) {
                continue;
            }

            foreach ($this->db->table($table)->select('academic_year')->distinct()->get()->getResultArray() as $row) {
                $code = self::validCode((string) $row['academic_year']);

                if ($code !== null) {
                    $codes[] = $code;
                }
            }
        }

        $codes = array_values(array_unique($codes));
        sort($codes);
        $now = date('Y-m-d H:i:s');

        foreach ($codes as $code) {
            $first = (int) substr($code, 0, 4);
            $this->db->table('academic_years')->insert([
                'code'       => $code,
                'name'       => 'Tahun Ajaran ' . $code,
                'starts_on'  => $first . '-07-01',
                'ends_on'    => ($first + 1) . '-06-30',
                'status'     => $code === $current ? 'active' : ($code < $current ? 'archived' : 'draft'),
                'is_current' => $code === $current ? 1 : 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * "2027/2028" when $code is a valid academic year (second year = first + 1), else null.
     */
    public static function validCode(string $code): ?string
    {
        $code = trim($code);

        if (preg_match('#\A(\d{4})/(\d{4})\z#', $code, $m) !== 1 || (int) $m[2] !== (int) $m[1] + 1) {
            return null;
        }

        return $code;
    }

    /**
     * The year that starts next July (school years start in July).
     */
    private static function defaultCode(): string
    {
        $year = (int) date('Y') + ((int) date('n') >= 7 ? 1 : 0);

        return $year . '/' . ($year + 1);
    }
}
