<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Every change of class, wave or an area status of a registration (D-115, D-121, D-127). Append-only;
 * the audit log keeps its own entries as well.
 */
class CreateRegistrationHistory extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'registration_id' => ['type' => 'INT', 'unsigned' => true],
            'area'            => ['type' => 'VARCHAR', 'constraint' => 30, 'comment' => 'class | wave | status | document_status | ...'],
            'from_value'      => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'to_value'        => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'reason'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'comment' => 'required for class and wave changes and exceptions'],
            'changed_by'      => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'null = applicant or system'],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['registration_id', 'created_at']);
        $this->forge->addForeignKey('registration_id', 'registrations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('changed_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('registration_history');
    }

    public function down(): void
    {
        $this->forge->dropTable('registration_history', true);
    }
}
