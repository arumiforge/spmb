<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Data move step 7 (overhaul plan 2.9): drops `applicants`, `waves` and `applicant_documents` once every
 * row lives in the new tables and nothing points at them any more. Always the last migration of the move.
 *
 * down() recreates the three tables empty with their last structure, so older migrations can roll back;
 * the data itself comes back only from the backup taken before the switch (`spmb backup production`).
 */
class DropOldRegistrationTables extends Migration
{
    public function up(): void
    {
        $this->forge->dropTable('applicant_documents', true);
        $this->forge->dropTable('applicants', true);
        $this->forge->dropTable('waves', true);
    }

    public function down(): void
    {
        $time = ['type' => 'DATETIME', 'null' => true];
        $str  = static fn (int $length, bool $null = true): array => ['type' => 'VARCHAR', 'constraint' => $length, 'null' => $null];

        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'academic_year'  => $str(9, false),
            'name'           => $str(60, false),
            'name_en'        => $str(60),
            'name_ar'        => $str(60),
            'starts_on'      => ['type' => 'DATE'],
            'ends_on'        => ['type' => 'DATE'],
            'quota'          => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'quota_mode'     => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'none'],
            'online_quota'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'description'    => ['type' => 'TEXT', 'null' => true],
            'description_en' => ['type' => 'TEXT', 'null' => true],
            'description_ar' => ['type' => 'TEXT', 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => $time,
            'updated_at'     => $time,
            'deleted_at'     => $time,
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['academic_year', 'starts_on']);
        $this->forge->createTable('waves', true);

        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'registration_number'  => $str(30, false),
            'academic_year'        => $str(9, false),
            'wave_id'              => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'method'               => $str(10, false),
            'status'               => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'registered'],
            'document_status'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'incomplete'],
            'full_name'            => $str(100, false),
            'name_key'             => $str(100, false),
            'gender'               => ['type' => 'CHAR', 'constraint' => 1],
            'birth_place'          => $str(60, false),
            'birth_date'           => ['type' => 'DATE'],
            'nik'                  => $str(16),
            'nisn'                 => $str(10),
            'kk_number'            => $str(16),
            'religion'             => $str(20),
            'address'              => $str(255),
            'village'              => $str(60),
            'district'             => $str(60),
            'regency'              => $str(60),
            'province'             => $str(60),
            'province_code'        => $str(2),
            'regency_code'         => $str(5),
            'district_code'        => $str(8),
            'village_code'         => $str(13),
            'phone'                => $str(20),
            'father_name'          => $str(100),
            'father_occupation'    => $str(60),
            'father_income'        => $str(60),
            'mother_name'          => $str(100),
            'mother_occupation'    => $str(60),
            'mother_income'        => $str(60),
            'has_guardian'         => ['type' => 'TINYINT', 'constraint' => 1, 'null' => true],
            'guardian_name'        => $str(100),
            'guardian_relation'    => $str(30),
            'guardian_occupation'  => $str(60),
            'guardian_income'      => $str(60),
            'parent_phone'         => $str(20, false),
            'parent_email'         => $str(100),
            'previous_school_id'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'previous_school_name' => $str(150),
            'graduation_year'      => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true],
            'possible_duplicate'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'access_token_hash'    => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
            'notes'                => ['type' => 'TEXT', 'null' => true],
            'created_by'           => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'registered_at'        => ['type' => 'DATETIME'],
            'created_at'           => $time,
            'updated_at'           => $time,
            'deleted_at'           => $time,
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('registration_number');
        $this->forge->addUniqueKey('access_token_hash');
        $this->forge->addKey('nik');
        $this->forge->addKey('nisn');
        $this->forge->addKey(['name_key', 'birth_date']);
        $this->forge->addKey(['academic_year', 'wave_id']);
        $this->forge->addKey(['academic_year', 'status', 'deleted_at'], false, false, 'applicants_year_status');
        $this->forge->addKey('status');
        $this->forge->addKey('registered_at');
        $this->forge->addForeignKey('wave_id', 'waves', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('previous_school_id', 'ref_sekolah', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('applicants', true);

        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'applicant_id'     => ['type' => 'INT', 'unsigned' => true],
            'document_type_id' => ['type' => 'INT', 'unsigned' => true],
            'file_path'        => $str(255),
            'original_name'    => $str(255),
            'mime'             => $str(100),
            'size_bytes'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'note'             => $str(255),
            'uploaded_by'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'verified_by'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'verified_at'      => $time,
            'created_at'       => $time,
            'updated_at'       => $time,
            'deleted_at'       => $time,
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['applicant_id', 'document_type_id']);
        $this->forge->addKey('status');
        $this->forge->addForeignKey('applicant_id', 'applicants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('document_type_id', 'document_types', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('uploaded_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('verified_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('applicant_documents', true);
    }
}
