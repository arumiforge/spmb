<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Father, mother and guardian of a student. No occupation, education or income here: those are asked
 * only in the re-registration interview (D-126, interview_guardians).
 */
class CreateGuardians extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'student_id'        => ['type' => 'INT', 'unsigned' => true],
            'relation'          => ['type' => 'VARCHAR', 'constraint' => 10, 'comment' => 'father | mother | guardian'],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'guardian_relation' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'comment' => 'for guardian: kakek, paman, ...'],
            'is_alive'          => ['type' => 'TINYINT', 'constraint' => 1, 'null' => true, 'comment' => 'null = not asked'],
            'nik'               => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => true],
            'phone'             => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'email'             => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'address'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'comment' => "only when different from the student's"],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['student_id', 'relation']);
        $this->forge->addForeignKey('student_id', 'students', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('guardians');
    }

    public function down(): void
    {
        $this->forge->dropTable('guardians', true);
    }
}
