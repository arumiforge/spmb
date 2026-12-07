<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Lists of the re-registration interview (D-126): occupations, education levels and income bands.
 * Created now (overhaul stage 3) because the data move puts the old form answers there; the screens come
 * in stage 15. Occupations and bands start from the settings lists the old form used.
 */
class CreateInterviewLists extends Migration
{
    private const EDUCATION = [
        'Tidak sekolah', 'SD/sederajat', 'SMP/sederajat', 'SMA/sederajat', 'D1/D2/D3', 'D4/S1', 'S2', 'S3',
    ];

    public function up(): void
    {
        foreach (['occupations', 'education_levels', 'income_bands'] as $table) {
            $fields = [
                'id'       => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'label'    => ['type' => 'VARCHAR', 'constraint' => 80],
                'label_en' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'label_ar' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            ];

            if ($table === 'income_bands') {
                $fields['min_amount'] = ['type' => 'DECIMAL', 'constraint' => '14,2', 'null' => true];
                $fields['max_amount'] = ['type' => 'DECIMAL', 'constraint' => '14,2', 'null' => true];
            }

            $this->forge->addField($fields + [
                'sort_order' => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
                'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->createTable($table);
        }

        $occupations = array_filter(
            self::list('Pendaftaran.occupationOptions'),
            static fn (string $label): bool => mb_strtolower($label) !== 'sudah meninggal', // a guardian's is_alive now
        );
        $this->seed('occupations', $occupations);
        $this->seed('education_levels', self::EDUCATION);
        $this->seed('income_bands', array_filter(
            self::list('Pendaftaran.incomeOptions'),
            static fn (string $label): bool => mb_strtolower($label) !== 'tidak berpenghasilan', // income_status no_income
        ));
    }

    public function down(): void
    {
        foreach (['income_bands', 'education_levels', 'occupations'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }

    /**
     * @param iterable<string> $labels
     */
    private function seed(string $table, iterable $labels): void
    {
        $now   = date('Y-m-d H:i:s');
        $order = 0;

        foreach ($labels as $label) {
            $this->db->table($table)->insert([
                'label'      => mb_substr($label, 0, 80),
                'sort_order' => ++$order,
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * @return list<string>
     */
    private static function list(string $key): array
    {
        $value = setting($key);

        return is_array($value) ? array_values(array_filter(array_map(static fn ($v): string => trim((string) $v), $value), static fn (string $v): bool => $v !== '')) : [];
    }
}
