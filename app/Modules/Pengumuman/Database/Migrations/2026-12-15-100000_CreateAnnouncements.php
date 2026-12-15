<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Announcements per academic year and optional wave (D-124): general (public) or result (personal results);
 * draft → approved (visible from publish_at) → published (marked by `pengumuman:terbitkan`). Owned by the
 * coordinator (overhaul stage 13).
 */
class CreateAnnouncements extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'academic_year_id' => ['type' => 'INT', 'unsigned' => true],
            'wave_id'          => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'kind'             => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'general', 'comment' => 'general | result'],
            'slug'             => ['type' => 'VARCHAR', 'constraint' => 120],
            'title'            => ['type' => 'VARCHAR', 'constraint' => 200],
            'title_en'         => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'title_ar'         => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'body'             => ['type' => 'MEDIUMTEXT'],
            'body_en'          => ['type' => 'MEDIUMTEXT', 'null' => true],
            'body_ar'          => ['type' => 'MEDIUMTEXT', 'null' => true],
            'audience'         => ['type' => 'JSON', 'null' => true, 'comment' => 'result: filter (wave, class, session, ids)'],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'draft', 'comment' => 'draft | approved | published'],
            'approved_by'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_at'      => ['type' => 'DATETIME', 'null' => true],
            'publish_at'       => ['type' => 'DATETIME', 'null' => true],
            'published_at'     => ['type' => 'DATETIME', 'null' => true],
            'created_by'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey(['status', 'publish_at']);
        $this->forge->addKey(['academic_year_id', 'kind']);
        $this->forge->addForeignKey('academic_year_id', 'academic_years', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('wave_id', 'registration_waves', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('approved_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('announcements');
    }

    public function down(): void
    {
        $this->forge->dropTable('announcements', true);
    }
}
