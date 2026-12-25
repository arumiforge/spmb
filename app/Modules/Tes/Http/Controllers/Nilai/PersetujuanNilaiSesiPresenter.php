<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Nilai;

use App\Models\User;
use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Models\TestSummary;
use App\Modules\Tes\Participants\ParticipantFilters;
use App\Modules\Tes\Participants\ParticipantQuery;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Modules\Tes\Scores\Decimal;
use App\Modules\Tes\Scores\ScoreApproval;
use App\Modules\Tes\Support\DayLabel;

/** Props of the approval page of one session: the active components and every seated applicant with their values. */
final readonly class PersetujuanNilaiSesiPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function props(TestSession $session, User $staff): array
    {
        $session->loadMissing('room');
        $name = $session->label ?? $session->room->name;
        $components = TestComponent::query()->ofYear($session->academic_year_id)->where('is_active', true)->get();
        $action = static fn (string $route): string => route('tes.nilai.persetujuan.'.$route, $session, absolute: false);

        return [
            'title' => Copy::get('NilaiPersetujuan.sessionTitle', ['name' => $name]),
            'description' => implode(' · ', [
                DayLabel::of($session->test_date).', '.$session->starts_at.'–'.$session->ends_at, $session->room->name,
            ]),
            'breadcrumbs' => [
                ['label' => Copy::get('NilaiPersetujuan.crumb')],
                ['label' => Copy::get('NilaiPersetujuan.title'), 'url' => route('tes.nilai.persetujuan', absolute: false)],
                ['label' => $name],
            ],
            'components' => $components->map(static fn (TestComponent $component): array => [
                'id' => $component->id,
                'name' => $component->name,
                'weight' => $component->weight === null ? null : Decimal::plain($component->weight),
            ])->values()->all(),
            'rows' => $this->rows($session, array_values($components->map(static fn (TestComponent $component): int => $component->id)->all())),
            // The school's choice in Alur Pendaftaran (D-273); the dialog of "Umumkan nilai" says it.
            'parentsSeeScores' => StandardFlow::option('announcement', 'show_scores'),
            'limits' => ['reasonMin' => ScoreApproval::REASON_MIN, 'textMax' => ScoreApproval::TEXT_MAX],
            'abilities' => ['enter' => $staff->can(TesServiceProvider::SCORE_ENTRY)],
            'actions' => [
                'approve' => $action('setujui'),
                'publish' => $action('umumkan'),
                'reopen' => $action('buka'),
                'note' => $action('catatan'),
                'entry' => route('tes.nilai.sesi', $session, absolute: false),
            ],
        ];
    }

    /**
     * @param  list<int>  $componentIds
     * @return list<array<string, mixed>>
     */
    private function rows(TestSession $session, array $componentIds): array
    {
        $seats = ParticipantQuery::seated($session->academic_year_id, new ParticipantFilters(sessionId: $session->id))
            ->with(['registration.student', 'registration.classType'])
            ->get();
        $ids = $seats->map(static fn (TestAssignment $seat): int => $seat->registration_id)->all();
        $results = TestResult::query()->whereIn('registration_id', $ids)->whereIn('component_id', $componentIds)->get()->groupBy('registration_id');
        $summaries = TestSummary::query()->whereIn('registration_id', $ids)->get()->keyBy('registration_id');

        return array_values($seats->map(static function (TestAssignment $seat) use ($results, $summaries): array {
            $registration = $seat->registration;
            $own = $results->get($registration->id) ?? TestResult::query()->getModel()->newCollection();
            $summary = $summaries->get($registration->id);
            $filled = $own->filter(static fn (TestResult $result): bool => $result->hasValue());

            return [
                'id' => $registration->id,
                'number' => $registration->registration_number,
                'name' => $registration->student->full_name,
                'className' => $registration->classType?->name,
                'seat' => $seat->seat_number,
                'attendance' => $seat->status->value,
                'values' => array_values($filled->map(static fn (TestResult $result): array => [
                    'id' => $result->id,
                    'component' => $result->component_id,
                    'value' => $result->score === null ? $result->grade : Decimal::plain($result->score),
                    'status' => $result->status->value,
                ])->all()),
                'total' => $summary?->total === null ? null : Decimal::plain($summary->total),
                'weighted' => $summary?->weighted_total === null ? null : Decimal::plain($summary->weighted_total),
                'entryNote' => $own->first(static fn (TestResult $result): bool => $result->note !== null)?->note,
                'recommendation' => $summary?->recommendation,
            ];
        })->all());
    }
}
