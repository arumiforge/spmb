<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Students: the child's master identity (D-133), apart from the yearly registrations.
 */
class CreateStudents extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'full_name'      => ['type' => 'VARCHAR', 'constraint' => 100],
            'name_key'       => ['type' => 'VARCHAR', 'constraint' => 100, 'comment' => 'normalised name for duplicate checks'],
            'gender'         => ['type' => 'CHAR', 'constraint' => 1, 'comment' => 'L | P'],
            'birth_place'    => ['type' => 'VARCHAR', 'constraint' => 60],
            'birth_date'     => ['type' => 'DATE'],
            'nik'            => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => true],
            'nisn'           => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'kk_number'      => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => true],
            'religion'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'address'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'rt'             => ['type' => 'VARCHAR', 'constraint' => 3, 'null' => true],
            'rw'             => ['type' => 'VARCHAR', 'constraint' => 3, 'null' => true],
            'village'        => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'district'       => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'regency'        => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'province'       => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'province_code'  => ['type' => 'VARCHAR', 'constraint' => 2, 'null' => true],
            'regency_code'   => ['type' => 'VARCHAR', 'constraint' => 5, 'null' => true],
            'district_code'  => ['type' => 'VARCHAR', 'constraint' => 8, 'null' => true],
            'village_code'   => ['type' => 'VARCHAR', 'constraint' => 13, 'null' => true],
            'postal_code'    => ['type' => 'VARCHAR', 'constraint' => 5, 'null' => true],
            'child_order'    => ['type' => 'TINYINT', 'unsigned' => true, 'null' => true],
            'siblings_count' => ['type' => 'TINYINT', 'unsigned' => true, 'null' => true],
            'phone'          => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'comment' => "the child's own number"],
            'achievements'   => ['type' => 'TEXT', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['name_key', 'birth_date']);
        $this->forge->addKey('birth_date');
        $this->forge->addKey('nik');
        $this->forge->addKey('nisn');
        $this->forge->addKey('regency_code');
        $this->forge->addKey('district_code');
        $this->forge->addKey('village_code');
        $this->forge->createTable('students');
    }

    public function down(): void
    {
        $this->forge->dropTable('students', true);
    }
}
