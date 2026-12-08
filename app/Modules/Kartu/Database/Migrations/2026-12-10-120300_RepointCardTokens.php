<?php

declare(strict_types=1);

namespace Modules\Kartu\Database\Migrations;

use App\Database\Concerns\RenamesApplicantColumn;
use CodeIgniter\Database\Migration;

/**
 * card_tokens.applicant_id becomes registration_id (same ids, so printed cards keep working).
 */
class RepointCardTokens extends Migration
{
    use RenamesApplicantColumn;

    public function up(): void
    {
        $this->renameApplicantColumn('card_tokens', 'registration the card belongs to', ['registration_id'], false);
    }

    public function down(): void
    {
        $this->restoreApplicantColumn('card_tokens', ['applicant_id'], false);
    }
}
