<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * One admission result per registration (D-124): outcome code (Config\Pengumuman::$outcomes), class placed in,
 * note for the applicant; draft → approved → published. Shown to the applicant only through a visible result
 * announcement (announcement_id). Owned by the coordinator (overhaul stage 13).
 */
class CreateAdmissionResults extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'registration_id' => ['type' => 'INT', 'unsigned' => true],
            'announcement_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'outcome'         => ['type' => 'VARCHAR', 'constraint' => 20],
            'class_type_id'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'note'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'draft', 'comment' => 'draft | approved | published'],
            'publish_at'      => ['type' => 'DATETIME', 'null' => true, 'comment' => 'copied from the announcement when attached'],
            'decided_by'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_by'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_at'     => ['type' => 'DATETIME', 'null' => true],
            'published_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('registration_id');
        $this->forge->addKey(['announcement_id', 'status']);
        $this->forge->addKey('outcome');
        $this->forge->addForeignKey('registration_id', 'registrations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('announcement_id', 'announcements', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('class_type_id', 'class_types', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('decided_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('approved_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('admission_results');
    }

    public function down(): void
    {
        $this->forge->dropTable('admission_results', true);
    }
}
