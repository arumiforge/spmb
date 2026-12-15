<?php

declare(strict_types=1);

namespace Modules\Tes\Models;

use CodeIgniter\Model;

/**
 * Score summary per registration (table test_summaries, D-123). Written only by Services\ScoreSummary
 * (totals, status) and the approval package (recommendation). Shared interface of overhaul stage 12.
 */
class TestSummaryModel extends Model
{
    protected $table          = 'test_summaries';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['registration_id', 'total', 'weighted_total', 'recommendation', 'status', 'published_at'];

    /**
     * @return array<string, mixed>|null
     */
    public function forRegistration(int $registrationId): ?array
    {
        return $this->where('registration_id', $registrationId)->first();
    }
}
