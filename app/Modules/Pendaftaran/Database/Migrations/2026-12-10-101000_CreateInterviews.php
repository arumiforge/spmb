<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Parent/guardian interview at re-registration (D-126), readable only with wawancara.view. Created in
 * overhaul stage 3 for the data move of the old occupation and income answers; screens in stage 15.
 * Income is an amount or a band, never both (service rule), with a status that keeps known, no income,
 * unknown and not applicable apart.
 */
class CreateInterviews extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'registration_id'  => ['type' => 'INT', 'unsigned' => true],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'belum', 'comment' => 'belum | dalam_proses | selesai | pengecualian_disetujui'],
            'interviewer_id'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'started_at'       => ['type' => 'DATETIME', 'null' => true],
            'finished_at'      => ['type' => 'DATETIME', 'null' => true],
            'notes'            => ['type' => 'TEXT', 'null' => true],
            'exception_reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('registration_id');
        $this->forge->addForeignKey('registration_id', 'registrations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('interviewer_id', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('interviews');

        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'interview_id'       => ['type' => 'INT', 'unsigned' => true],
            'guardian_id'        => ['type' => 'INT', 'unsigned' => true],
            'occupation_id'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'occupation_other'   => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'education_level_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'income_status'      => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'unknown', 'comment' => 'known | no_income | unknown | not_applicable'],
            'income_amount'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'null' => true, 'comment' => 'per month; never with a band'],
            'income_band_id'     => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'never with an amount'],
            'dependants'         => ['type' => 'TINYINT', 'unsigned' => true, 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['interview_id', 'guardian_id']);
        $this->forge->addForeignKey('interview_id', 'interviews', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('guardian_id', 'guardians', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('occupation_id', 'occupations', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('education_level_id', 'education_levels', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('income_band_id', 'income_bands', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('interview_guardians');
    }

    public function down(): void
    {
        $this->forge->dropTable('interview_guardians', true);
        $this->forge->dropTable('interviews', true);
    }
}
