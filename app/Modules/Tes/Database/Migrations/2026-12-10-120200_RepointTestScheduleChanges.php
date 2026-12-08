<?php

declare(strict_types=1);

namespace Modules\Tes\Database\Migrations;

use App\Database\Concerns\RenamesApplicantColumn;
use CodeIgniter\Database\Migration;

/**
 * test_schedule_changes.applicant_id becomes registration_id.
 */
class RepointTestScheduleChanges extends Migration
{
    use RenamesApplicantColumn;

    public function up(): void
    {
        $this->renameApplicantColumn('test_schedule_changes', 'registration whose seat changed', ['registration_id', 'id'], false);
    }

    public function down(): void
    {
        $this->restoreApplicantColumn('test_schedule_changes', ['applicant_id', 'id'], false);
    }
}
