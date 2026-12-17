<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Re-registration per registration (D-127, D-160): status mirrors registrations.reregistration_status
 * (belum | dalam_proses | sudah | mengundurkan_diri | batal), an exception reason when staff confirm without
 * every condition met (or withdraw/cancel), the officer who confirmed and the proof number (counter
 * "proof:<academic_year_id>"). Owned by the coordinator (overhaul stage 15).
 */
class CreateReregistrations extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'registration_id'  => ['type' => 'INT', 'unsigned' => true],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'belum', 'comment' => 'belum | dalam_proses | sudah | mengundurkan_diri | batal'],
            'exception_reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'started_at'       => ['type' => 'DATETIME', 'null' => true],
            'started_by'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'confirmed_at'     => ['type' => 'DATETIME', 'null' => true],
            'confirmed_by'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'proof_number'     => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'notes'            => ['type' => 'TEXT', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('registration_id');
        $this->forge->addUniqueKey('proof_number');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('registration_id', 'registrations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('started_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('confirmed_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('reregistrations');
    }

    public function down(): void
    {
        $this->forge->dropTable('reregistrations', true);
    }
}
