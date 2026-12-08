<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * The statements an applicant ticked, with a snapshot of the text and version shown (D-116).
 * Append-only and never deleted: a registration with consent records cannot be removed (RESTRICT).
 */
class CreateConsentRecords extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'registration_id' => ['type' => 'INT', 'unsigned' => true],
            'statement_id'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'statement_code'  => ['type' => 'VARCHAR', 'constraint' => 40],
            'text'            => ['type' => 'TEXT'],
            'version'         => ['type' => 'SMALLINT', 'unsigned' => true],
            'answer'          => ['type' => 'TINYINT', 'constraint' => 1, 'comment' => '1 = ticked'],
            'answered_at'     => ['type' => 'DATETIME'],
            'ip_address'      => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('registration_id');
        $this->forge->addForeignKey('registration_id', 'registrations', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('statement_id', 'class_statements', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('consent_records');
    }

    public function down(): void
    {
        $this->forge->dropTable('consent_records', true);
    }
}
