<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Classes an applicant picks before the form (D-115). The one-digit code is the {K} number token (D-117).
 * Data move step 3 (plan 2.9): one "Kelas Reguler" with code 1; a school's other classes (the first
 * client's Tahfidz) come from its branding pack, not from code.
 */
class CreateClassTypes extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'code'           => ['type' => 'TINYINT', 'unsigned' => true, 'comment' => '0-9, the {K} number token'],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 60],
            'name_en'        => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'name_ar'        => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'description'    => ['type' => 'TEXT', 'null' => true],
            'description_en' => ['type' => 'TEXT', 'null' => true],
            'description_ar' => ['type' => 'TEXT', 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order'     => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('class_types');

        $now = date('Y-m-d H:i:s');
        $this->db->table('class_types')->insert([
            'code'           => 1,
            'name'           => 'Kelas Reguler',
            'name_en'        => 'Regular class',
            'name_ar'        => 'الفصل العادي',
            'description'    => 'Kelas umum dengan kurikulum sekolah.',
            'description_en' => 'The general class with the school curriculum.',
            'description_ar' => 'الفصل العام بمنهج المدرسة.',
            'is_active'      => 1,
            'sort_order'     => 1,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('class_types', true);
    }
}
