<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Results;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Staff\Listing\RegistrationTable;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Pengumuman\Enums\AnnouncementKind;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Modules\Pengumuman\Models\AdmissionResult;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Models\ResultOutcome;
use App\Modules\Pengumuman\Selection\SelectionStrategy;
use App\Modules\Tes\Enums\ResultStatus;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Models\TestSummary;
use App\Modules\Tes\Scores\Decimal;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\Request;

/**
 * Hasil Seleksi in the shape of the DataTable kit, with the choices of its filters and dialogs. Scores and the
 * committee's note are advice for staff; a row carries no NIK, NISN, KK number or family data.
 */
final readonly class ResultTable
{
    private const array PER_PAGE = [25, 50, 100];

    public function __construct(private SchoolSettings $settings, private SelectionStrategy $strategy, private SchoolTime $time) {}

    /**
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>, counts: array<string, int>}
     */
    public function page(Request $request, AcademicYear $year, ResultFilters $filters, bool $scores): array
    {
        $size = $this->settings->get('staff.list_page_size', 25);
        $default = is_int($size) && $size >= 10 && $size <= 100 ? $size : 25;
        $options = array_values(array_unique([$default, ...self::PER_PAGE]));
        sort($options);
        $perPage = in_array($request->integer('per_page'), $options, true) ? $request->integer('per_page') : $default;

        $page = ResultQuery::for($year, $filters, $scores)
            ->with(['student:id,full_name', 'wave:id,name', 'classType:id,name'])
            ->paginate($perPage);
        $registrations = $page->items();

        return [
            'data' => $this->rows($year, array_values($registrations), $scores),
            'meta' => [
                'page' => $page->currentPage(),
                'perPage' => $page->perPage(),
                'total' => $page->total(),
                'lastPage' => $page->lastPage(),
                'sort' => $filters->sort,
                'q' => $filters->search,
                'filters' => (object) $filters->chosen,
                'sortable' => $scores ? ResultFilters::SORTABLE : ['nomor', 'nama'],
                'defaultSort' => ResultFilters::DEFAULT_SORT,
                'perPageOptions' => $options,
                'defaultPerPage' => $default,
            ],
            'counts' => ResultQuery::counts($year, $filters, $scores),
        ];
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public function options(AcademicYear $year, bool $scores): array
    {
        $sessions = $scores ? TestSession::query()->where('academic_year_id', $year->id)->with('room')
            ->oldest('test_date')->oldest('starts_at')->orderBy('id')->get() : null;

        return [
            'waves' => array_values(RegistrationWave::query()->where('academic_year_id', $year->id)->ordered()->get()
                ->map(static fn (RegistrationWave $wave): array => ['value' => (string) $wave->id, 'label' => $wave->name])->all()),
            'classes' => array_values(ClassType::query()->ordered()->get()
                ->map(static fn (ClassType $class): array => ['value' => (string) $class->id, 'label' => $class->name, 'active' => $class->is_active])->all()),
            'sessions' => array_values($sessions?->map(static fn (TestSession $session): array => [
                'value' => (string) $session->id,
                'label' => implode(' · ', array_filter([
                    $session->label,
                    $session->test_date->translatedFormat('j M Y').' '.$session->starts_at,
                    $session->room->name,
                ], static fn (?string $part): bool => $part !== null && $part !== '')),
            ])->all() ?? []),
            'outcomes' => array_values(ResultOutcome::query()->ordered()->get()->map(static fn (ResultOutcome $outcome): array => [
                'id' => $outcome->id,
                'value' => $outcome->code,
                'label' => $outcome->labelIn('id'),
                'placed' => $outcome->is_placed,
                'active' => $outcome->is_active,
            ])->all()),
            'announcements' => array_values(Announcement::query()->where('academic_year_id', $year->id)
                ->where('kind', AnnouncementKind::Result)->withCount('results')->orderByDesc('id')->get()
                ->map(fn (Announcement $row): array => [
                    'id' => $row->id,
                    'title' => $row->title['id'],
                    'status' => $row->status->value,
                    'visible' => $row->isVisible(),
                    'publishAt' => $row->publish_at?->setTimezone($this->time->zone())->translatedFormat('l, j F Y \p\u\k\u\l H.i'),
                    'attached' => is_numeric($row->getAttribute('results_count')) ? (int) $row->getAttribute('results_count') : 0,
                ])->all()),
        ];
    }

    /**
     * @param  list<Registration>  $registrations
     * @return list<array<string, mixed>>
     */
    private function rows(AcademicYear $year, array $registrations, bool $scores): array
    {
        $ids = array_map(static fn (Registration $row): int => $row->id, $registrations);
        $results = AdmissionResult::query()->whereIn('registration_id', $ids)
            ->with(['outcome', 'classType', 'announcement'])->get()->keyBy('registration_id');
        $summaries = $scores ? TestSummary::query()->whereIn('registration_id', $ids)->get()->keyBy('registration_id') : null;
        $suggestions = $this->strategy->suggestions($year, $ids);
        $outcomes = $suggestions === [] ? null : ResultOutcome::query()->where('is_active', true)->get()->keyBy('id');

        return array_map(function (Registration $row) use ($results, $summaries, $suggestions, $outcomes): array {
            $result = $results->get($row->id);
            $summary = $summaries?->get($row->id);
            $suggestion = $suggestions[$row->id] ?? null;
            $suggested = $suggestion === null ? null : $outcomes?->get($suggestion->outcomeId);

            return [
                'id' => $row->id,
                'number' => $row->registration_number,
                'name' => $row->student->full_name,
                'className' => $row->classType->name,
                'waveName' => $row->wave->name,
                'url' => RegistrationTable::detailUrl($row->id),
                'score' => $summary === null ? null : [
                    'total' => $summary->total === null ? null : Decimal::plain($summary->total),
                    'weighted' => $summary->weighted_total === null ? null : Decimal::plain($summary->weighted_total),
                    'recommendation' => $summary->recommendation,
                    'draft' => $summary->status === ResultStatus::Draft,
                ],
                'suggestion' => $suggestion === null || $suggested === null ? null : [
                    'label' => $suggested->labelIn('id'),
                    'reason' => $suggestion->reason,
                ],
                'result' => $result === null ? null : self::result($result),
            ];
        }, $registrations);
    }

    /**
     * @return array<string, mixed>
     */
    private static function result(AdmissionResult $result): array
    {
        $visible = $result->announcement?->isVisible() === true;

        return [
            'outcomeId' => $result->outcome_id,
            'outcome' => $result->outcome->labelIn('id'),
            'classId' => $result->class_type_id,
            'className' => $result->classType?->name,
            'note' => $result->note,
            'status' => $result->status->value,
            'attachable' => $result->status === PublicationStatus::Approved && ! $visible,
            'announcement' => $result->announcement === null ? null : ['id' => $result->announcement->id, 'title' => $result->announcement->title['id'], 'visible' => $visible],
        ];
    }
}
