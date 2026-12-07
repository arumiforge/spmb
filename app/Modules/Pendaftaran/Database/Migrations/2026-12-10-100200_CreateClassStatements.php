<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Final statements the applicant ticks (D-116): class_type_id NULL = every class. Editing the text raises
 * the version, so consent_records can show what was ticked. Data move step 3: the base statement
 * "data yang diisikan benar" for every class.
 */
class CreateClassStatements extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'class_type_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'null = every class'],
            'code'          => ['type' => 'VARCHAR', 'constraint' => 40],
            'text'          => ['type' => 'TEXT'],
            'text_en'       => ['type' => 'TEXT', 'null' => true],
            'text_ar'       => ['type' => 'TEXT', 'null' => true],
            'version'       => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 1],
            'is_required'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order'    => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['class_type_id', 'code']);
        $this->forge->addKey('code');
        $this->forge->addForeignKey('class_type_id', 'class_types', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('class_statements');

        $now = date('Y-m-d H:i:s');
        $this->db->table('class_statements')->insert([
            'class_type_id' => null,
            'code'          => 'data_benar',
            'text'          => 'Saya menyatakan bahwa data yang saya isikan benar.',
            'text_en'       => 'I declare that the data I have entered is true.',
            'text_ar'       => 'أُقِرُّ بأن البيانات التي أدخلتُها صحيحة.',
            'version'       => 1,
            'is_required'   => 1,
            'is_active'     => 1,
            'sort_order'    => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('class_statements', true);
    }
}
