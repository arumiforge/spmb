<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Data move step 6 (overhaul plan 2.9): audit entries of the old tables point at the new ones. The data
 * move keeps the ids (registrations = applicants, registration_waves = waves, student_documents =
 * applicant_documents), so only the subject type changes and Riwayat keeps linking to the right record.
 */
class RepointAuditSubjects extends Migration
{
    public const MAP = [
        'applicants'          => 'registrations',
        'waves'               => 'registration_waves',
        'applicant_documents' => 'student_documents',
    ];

    public function up(): void
    {
        foreach (self::MAP as $old => $new) {
            $this->db->table('audit_logs')->where('subject_type', $old)->update(['subject_type' => $new]);
        }
    }

    public function down(): void
    {
        foreach (self::MAP as $old => $new) {
            $this->db->table('audit_logs')->where('subject_type', $new)->update(['subject_type' => $old]);
        }
    }
}
