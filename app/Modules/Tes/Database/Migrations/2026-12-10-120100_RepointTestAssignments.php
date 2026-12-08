<?php

declare(strict_types=1);

namespace Modules\Tes\Database\Migrations;

use App\Database\Concerns\RenamesApplicantColumn;
use CodeIgniter\Database\Migration;

/**
 * test_assignments.applicant_id becomes registration_id (one seat per registration); the status
 * gains "finished" (D-123).
 */
class RepointTestAssignments extends Migration
{
    use RenamesApplicantColumn;

    public function up(): void
    {
        $this->renameApplicantColumn('test_assignments', 'one seat per registration', ['registration_id'], true);
        $this->forge->modifyColumn('test_assignments', [
            'status' => ['name' => 'status', 'type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => 'pending', 'comment' => 'pending | present | absent | finished | rescheduled'],
        ]);
    }

    public function down(): void
    {
        $this->db->table('test_assignments')->where('status', 'finished')->update(['status' => 'present']);
        $this->restoreApplicantColumn('test_assignments', ['applicant_id'], true);
    }
}
