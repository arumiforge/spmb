<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Registration waves with times (D-121), replacing `waves`. The number (1-9) is the {G} token (D-117).
 * Data move step 2 (plan 2.9): every wave keeps its id; dates become 00:00 / 23:59:59 WIB; numbers follow
 * the start order within each year. test_sessions.wave_id is repointed by the Tes migrations.
 */
class CreateRegistrationWaves extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'                       => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'academic_year_id'         => ['type' => 'INT', 'unsigned' => true],
            'number'                   => ['type' => 'TINYINT', 'unsigned' => true, 'comment' => '1-9, the {G} number token'],
            'name'                     => ['type' => 'VARCHAR', 'constraint' => 60],
            'name_en'                  => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'name_ar'                  => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'opens_at'                 => ['type' => 'DATETIME', 'comment' => 'Asia/Jakarta'],
            'closes_at'                => ['type' => 'DATETIME', 'comment' => 'Asia/Jakarta'],
            'quota'                    => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'null = no limit'],
            'quota_mode'               => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'none', 'comment' => 'none | close | online_limit'],
            'online_quota'             => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'announcement_at'          => ['type' => 'DATETIME', 'null' => true],
            'reregistration_starts_at' => ['type' => 'DATETIME', 'null' => true],
            'reregistration_ends_at'   => ['type' => 'DATETIME', 'null' => true],
            'test_schedule_pending'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'comment' => 'card says the test schedule follows'],
            'description'              => ['type' => 'TEXT', 'null' => true],
            'description_en'           => ['type' => 'TEXT', 'null' => true],
            'description_ar'           => ['type' => 'TEXT', 'null' => true],
            'is_active'                => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'               => ['type' => 'DATETIME', 'null' => true],
            'updated_at'               => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'               => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['academic_year_id', 'number']);
        $this->forge->addKey(['academic_year_id', 'opens_at']);
        $this->forge->addForeignKey('academic_year_id', 'academic_years', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('registration_waves');

        $this->moveWaves();
    }

    public function down(): void
    {
        $this->forge->dropTable('registration_waves', true);
    }

    /**
     * Step 2 of the data move. Soft-deleted waves move too (tests sessions and audit entries may point at them).
     */
    private function moveWaves(): void
    {
        if (! $this->db->tableExists('waves')) {
            return;
        }

        $years = array_column($this->db->table('academic_years')->get()->getResultArray(), 'id', 'code');
        $waves = $this->db->table('waves')->orderBy('academic_year', 'ASC')->orderBy('deleted_at IS NOT NULL', 'ASC', false)
            ->orderBy('starts_on', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        $numbers = [];

        foreach ($waves as $wave) {
            $yearId = $years[trim((string) $wave['academic_year'])] ?? null;

            if ($yearId === null) {
                continue; // an invalid year string; such a wave was never usable
            }

            $number           = ($numbers[$yearId] ?? 0) + 1;
            $numbers[$yearId] = $number;

            $this->db->table('registration_waves')->insert([
                'id'               => (int) $wave['id'],
                'academic_year_id' => (int) $yearId,
                'number'           => min($number, 255),
                'name'             => $wave['name'],
                'name_en'          => $wave['name_en'] ?? null,
                'name_ar'          => $wave['name_ar'] ?? null,
                'opens_at'         => $wave['starts_on'] . ' 00:00:00',
                'closes_at'        => $wave['ends_on'] . ' 23:59:59',
                'quota'            => $wave['quota'],
                'quota_mode'       => $wave['quota_mode'] ?? 'none',
                'online_quota'     => $wave['online_quota'] ?? null,
                'description'      => $wave['description'],
                'description_en'   => $wave['description_en'] ?? null,
                'description_ar'   => $wave['description_ar'] ?? null,
                'is_active'        => (int) $wave['is_active'],
                'created_at'       => $wave['created_at'],
                'updated_at'       => $wave['updated_at'],
                'deleted_at'       => $wave['deleted_at'],
            ]);
        }
    }
}
