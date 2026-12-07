<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * One registration per student and academic year (D-133), replacing `applicants` (the data move keeps the
 * ids). Wave and class are the current ones; the initial wave number and class code are frozen when the
 * number is issued (D-117). Each area has its own status (D-127); registration_history records changes.
 */
class CreateRegistrations extends Migration
{
    public function up(): void
    {
        $status = static fn (string $default, string $values, int $length = 20): array => [
            'type' => 'VARCHAR', 'constraint' => $length, 'default' => $default, 'comment' => $values,
        ];

        $this->forge->addField([
            'id'                    => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'student_id'            => ['type' => 'INT', 'unsigned' => true],
            'academic_year_id'      => ['type' => 'INT', 'unsigned' => true],
            'registration_number'   => ['type' => 'VARCHAR', 'constraint' => 30, 'comment' => 'never reused or changed (D-117)'],
            'wave_id'               => ['type' => 'INT', 'unsigned' => true, 'comment' => 'current wave'],
            'initial_wave_number'   => ['type' => 'TINYINT', 'unsigned' => true, 'comment' => 'frozen at issue'],
            'class_type_id'         => ['type' => 'INT', 'unsigned' => true, 'comment' => 'current class'],
            'initial_class_code'    => ['type' => 'TINYINT', 'unsigned' => true, 'comment' => 'frozen at issue'],
            'method'                => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'mandiri', 'comment' => 'mandiri | dibantu (information only, D-119)'],
            'channel'               => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'public', 'comment' => 'public | admin (backup form)'],
            'origin_school_id'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'origin_school_name'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'comment' => 'free text when not in the list'],
            'origin_school_npsn'    => ['type' => 'VARCHAR', 'constraint' => 8, 'null' => true],
            'origin_school_type'    => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true, 'comment' => 'SD | MI | other'],
            'graduation_year'       => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true],
            'has_guardian'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'contact_phone'         => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'main WhatsApp number'],
            'contact_phone_owner'   => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'other', 'comment' => 'father | mother | guardian | other (D-120)'],
            'alt_phone'             => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'contact_email'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'status'                => $status('registered', 'registered | verified | cancelled'),
            'document_status'       => $status('incomplete', 'incomplete | pending | to_follow | complete'),
            'test_status'           => $status('unscheduled', 'unscheduled | scheduled | present | absent | finished'),
            'result_status'         => $status('none', 'none | published'),
            'reregistration_status' => $status('belum', 'belum | dalam_proses | sudah | mengundurkan_diri | batal'),
            'payment_status'        => $status('belum_bayar', 'belum_bayar | cicilan | lunas | lebih_bayar | bebas_biaya'),
            'equipment_status'      => $status('belum', 'belum | sebagian | lengkap'),
            'administration_status' => $status('belum_lengkap', 'belum_lengkap | lengkap | ditutup'),
            'interview_status'      => $status('belum', 'belum | dalam_proses | selesai | pengecualian_disetujui', 30),
            'possible_duplicate'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'access_token_hash'     => ['type' => 'CHAR', 'constraint' => 64, 'null' => true, 'comment' => 'sha256 of the private link token (D-008)'],
            'notes'                 => ['type' => 'TEXT', 'null' => true, 'comment' => 'staff only'],
            'created_by'            => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'staff on the backup form'],
            'registered_at'         => ['type' => 'DATETIME', 'comment' => 'decides the wave (server time)'],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('registration_number');
        $this->forge->addUniqueKey('access_token_hash');
        $this->forge->addUniqueKey(['student_id', 'academic_year_id']);
        $this->forge->addKey(['academic_year_id', 'status', 'deleted_at']);
        $this->forge->addKey(['academic_year_id', 'wave_id']);
        $this->forge->addKey(['academic_year_id', 'class_type_id']);
        $this->forge->addKey('contact_phone');
        $this->forge->addKey('registered_at');
        $this->forge->addForeignKey('student_id', 'students', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('academic_year_id', 'academic_years', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('wave_id', 'registration_waves', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('class_type_id', 'class_types', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('origin_school_id', 'ref_sekolah', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('registrations');
    }

    public function down(): void
    {
        $this->forge->dropTable('registrations', true);
    }
}
