<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Models;

use CodeIgniter\Model;

/**
 * Answers of one guardian in an interview (D-126): occupation, education, income (an amount or a band, never
 * both, with a status that keeps known, no income, unknown and not applicable apart) and dependants. Not
 * Auditable on purpose: income values must never reach the audit log (Services\InterviewService logs markers).
 */
class InterviewGuardianModel extends Model
{
    public const INCOME_STATUSES = ['known', 'no_income', 'unknown', 'not_applicable'];

    protected $table         = 'interview_guardians';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'interview_id', 'guardian_id', 'occupation_id', 'occupation_other', 'education_level_id',
        'income_status', 'income_amount', 'income_band_id', 'dependants',
    ];

    /**
     * Answers of an interview keyed by guardian id.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forInterview(int $interviewId): array
    {
        $out = [];

        foreach ($this->where('interview_id', $interviewId)->findAll() as $row) {
            $out[(int) $row['guardian_id']] = $row;
        }

        return $out;
    }
}
