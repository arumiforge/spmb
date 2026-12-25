<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Nilai;

use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Enums\ResultStatus;
use App\Modules\Tes\Http\Controllers\Kehadiran\KehadiranSesiController;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestResultVersion;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Participants\ParticipantFilters;
use App\Modules\Tes\Participants\ParticipantQuery;
use App\Modules\Tes\Scores\Decimal;
use App\Modules\Tes\Scores\ScoreEntry;
use Illuminate\Database\Eloquent\Collection;

/**
 * Props of the score sheet: one row per applicant seated in the session, one cell per active component of its year.
 * What may be typed follows ScoreEntry: applicants recorded present or finished, values that are still drafts, and the
 * note while none of the applicant's values is approved. A session of another year is filled in the same way, with that
 * year's components.
 */
final readonly class IsiNilaiSesiPresenter
{
    public function __construct(private SchoolTime $time) {}

    /**
     * @return array<string, mixed>
     */
    public function props(TestSession $session): array
    {
        $session->loadMissing(['room', 'wave', 'academicYear']);
        $name = $session->label ?? $session->room->name;
        $components = TestComponent::query()->ofYear($session->academic_year_id)->where('is_active', true)->get();
        $rows = $this->rows($session, $components);

        return [
            'title' => Copy::get('NilaiIsi.sheetTitle', ['name' => $name]),
            'description' => KehadiranSesiController::sessionLabel($session),
            'breadcrumbs' => [
                ['label' => Copy::get('NilaiIsi.crumb')],
                ['label' => Copy::get('NilaiIsi.title'), 'url' => route('tes.nilai', absolute: false)],
                ['label' => $name],
            ],
            'otherYear' => $session->academicYear->is_current ? null : $session->academicYear->name,
            'components' => $components->map(static fn (TestComponent $component): array => [
                'id' => $component->id,
                'name' => $component->name,
                'kind' => $component->kind->value,
                'min' => Decimal::plain($component->min_score ?? ''),
                'max' => Decimal::plain($component->max_score ?? ''),
                'options' => $component->grade_options ?? [],
            ])->all(),
            'rows' => $rows,
            'counts' => [
                'seated' => count($rows),
                'eligible' => count(array_filter($rows, static fn (array $row): bool => $row['canEnter'])),
                'complete' => count(array_filter($rows, static fn (array $row): bool => $row['canEnter'] && $row['complete'])),
            ],
            'limits' => ['note' => ScoreEntry::NOTE_MAX],
            'actions' => ['save' => route('tes.nilai.simpan', $session, absolute: false)],
            'links' => ['back' => route('tes.nilai', absolute: false)],
        ];
    }

    /**
     * @return list<array{version: int, value: string|null, status: string, note: string|null, reason: string|null, by: string|null, at: string}>
     */
    public function versions(TestResult $result): array
    {
        $versions = $result->versions()->reorder()->latest('version')->with('changer')->get();

        return array_values($versions->map(fn (TestResultVersion $version): array => [
            'version' => $version->version,
            'value' => self::value($version->score, $version->grade),
            'status' => $version->status->value,
            'note' => $version->note,
            'reason' => $version->reason,
            'by' => $version->changer?->name,
            'at' => $version->created_at->toImmutable()->setTimezone($this->time->zone())->settings(['locale' => 'id'])->translatedFormat('j F Y, H:i'),
        ])->all());
    }

    /**
     * @param  Collection<int, TestComponent>  $components
     * @return list<array{id: int, seat: int|null, number: string, name: string, attendance: string, canEnter: bool, note: string, noteLocked: bool, complete: bool, cells: array<int, array{value: string, status: string|null, history: string|null}>}>
     */
    private function rows(TestSession $session, Collection $components): array
    {
        $seats = ParticipantQuery::seated($session->academic_year_id, new ParticipantFilters(sessionId: $session->id))
            ->with('registration.student')
            ->get();
        // Also values of components that are switched off: they can lock the note too.
        $results = TestResult::query()->whereIn('registration_id', $seats->pluck('registration_id'))->orderBy('id')->get()
            ->groupBy('registration_id');

        return array_values($seats->map(static function (TestAssignment $seat) use ($components, $results): array {
            /** @var Collection<int, TestResult> $own */
            $own = $results->get($seat->registration_id) ?? new Collection;
            $byComponent = $own->keyBy('component_id');
            $cells = [];

            foreach ($components as $component) {
                $result = $byComponent->get($component->id);
                $cells[$component->id] = [
                    'value' => self::value($result?->score, $result?->grade) ?? '',
                    'status' => $result?->status->value,
                    'history' => $result instanceof TestResult ? route('tes.nilai.riwayat', $result, absolute: false) : null,
                ];
            }

            return [
                'id' => $seat->registration_id,
                'seat' => $seat->seat_number,
                'number' => $seat->registration->registration_number,
                'name' => $seat->registration->student->full_name,
                'attendance' => $seat->status->value,
                'canEnter' => in_array($seat->status, [AssignmentStatus::Present, AssignmentStatus::Finished], true),
                'note' => $own->first(static fn (TestResult $result): bool => $result->note !== null)->note ?? '',
                'noteLocked' => $own->contains(static fn (TestResult $result): bool => $result->status !== ResultStatus::Draft),
                'complete' => $cells !== [] && ! in_array('', array_column($cells, 'value'), true),
                'cells' => $cells,
            ];
        })->all());
    }

    private static function value(?string $score, ?string $grade): ?string
    {
        return $score === null ? $grade : Decimal::plain($score);
    }
}
