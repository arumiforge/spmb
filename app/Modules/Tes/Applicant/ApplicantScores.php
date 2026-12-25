<?php

declare(strict_types=1);

namespace App\Modules\Tes\Applicant;

use App\Modules\Pendaftaran\Applicant\Contracts\StatusScores;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Tes\Enums\ResultStatus;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestSummary;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Modules\Tes\Scores\Decimal;
use App\Modules\Tes\Scores\ScoreLine;
use App\Platform\Modules\ModuleManager;

/**
 * The applicant's announced scores for the status page (D-155, D-273). Every condition is checked at each request:
 * the module is on, the school shows scores to applicants (off by default), the registration is not cancelled and
 * every active component of the year is announced. The note of a value and the committee's note are not read at all.
 */
final readonly class ApplicantScores implements StatusScores
{
    public function __construct(private ModuleManager $modules) {}

    public function forApplicant(Registration $registration): ?array
    {
        if (! $this->modules->isEnabled(TesServiceProvider::KEY)
            || ! StandardFlow::option('announcement', 'show_scores')
            || $registration->status === RegistrationStatus::Cancelled
            || $registration->trashed()) {
            return null;
        }

        $components = TestComponent::query()->ofYear($registration->academic_year_id)->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')->get();
        $results = TestResult::query()->select(['id', 'component_id', 'score', 'grade', 'status'])
            ->where('registration_id', $registration->id)->get()->keyBy('component_id');
        $rows = [];

        foreach ($components as $component) {
            $result = $results->get($component->id);
            $value = $result?->status === ResultStatus::Published ? ScoreLine::value($result) : null;

            if ($value === null) {
                return null;
            }

            $rows[] = ['name' => $component->name, 'value' => $value];
        }

        $summary = TestSummary::query()->where('registration_id', $registration->id)->first(['id', 'total', 'weighted_total', 'status']);

        if ($rows === [] || $summary?->status !== ResultStatus::Published) {
            return null;
        }

        return [
            'rows' => $rows,
            'total' => $summary->total === null ? null : Decimal::plain($summary->total),
            'weighted' => $summary->weighted_total === null ? null : Decimal::plain($summary->weighted_total),
        ];
    }
}
