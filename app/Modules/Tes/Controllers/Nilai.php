<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestComponentModel;
use Modules\Tes\Models\TestResultModel;
use Modules\Tes\Models\TestRoomModel;
use Modules\Tes\Models\TestSessionModel;

/**
 * Isi Nilai (D-123, overhaul stage 12), permission nilai.input, React page `Tes/Nilai`: the test sessions of the
 * current academic year with date, time, room, participants, how many came, how many have every score filled
 * in, and the results per status; filters for date and room, search on name and room. Without a chosen sort the
 * list starts with today, then past sessions (newest first, where scores are entered), then upcoming ones.
 * One session's sheet is NilaiSesi.
 */
class Nilai extends BaseController
{
    /**
     * GET admin/tes/nilai.
     */
    public function index(): ResponseInterface
    {
        $yearId     = model(AcademicYearModel::class, false)->currentId();
        $today      = date('Y-m-d');
        $sessions   = model(TestSessionModel::class, false);
        $rooms      = model(TestRoomModel::class)->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll();
        $dates      = $sessions->datesOfYear($yearId);
        $components = array_map('intval', array_column(model(TestComponentModel::class, false)->forYear($yearId, true), 'id'));

        $table = TableParams::make()
            ->sortable(['tanggal' => 's.test_date, s.starts_at, r.sort_order'])
            ->searchable(['s.label', 'r.name'])
            ->filter('tanggal', 's.test_date', $dates)
            ->filter('ruang', 's.room_id', array_map('intval', array_column($rooms, 'id')))
            ->tiebreaker('s.id')
            ->fromRequest($this->request);

        return Inertia::render('Tes/Nilai', [
            'title'       => lang('TesNilai.title'),
            'description' => lang('TesNilai.subtitle'),
            'breadcrumbs' => self::breadcrumbs(),
            'sessions'    => static function () use ($table, $sessions, $yearId, $today, $components): array {
                // Run the progress query first: building another query in between loses the aliases of this one.
                $progress = model(TestResultModel::class, false)->progressBySession($yearId, $components);
                $builder  = $sessions->statsBuilder(['academic_year_id' => $yearId]);

                if ($table->sort() === null) {
                    $day = db_connect()->escape($today);
                    $builder->orderBy("CASE WHEN s.test_date = {$day} THEN 0 WHEN s.test_date < {$day} THEN 1 ELSE 2 END", 'ASC', false)
                        ->orderBy("ABS(DATEDIFF(s.test_date, {$day}))", 'ASC', false)
                        ->orderBy('s.starts_at', 'ASC')
                        ->orderBy('r.sort_order', 'ASC');
                }

                return $table->paginate($builder, static fn (array $row): array => self::row(TestSessionModel::statsRow($row), $progress[(int) $row['id']] ?? null, $today));
            },
            'hasAny'        => $dates !== [],
            'hasComponents' => $components !== [],
            'components'    => count($components),
            'options'       => [
                'dates' => array_map(static fn (string $d): array => ['value' => $d, 'label' => TestSchedule::dayLabel($d)], $dates),
                'rooms' => array_map(static fn (array $room): array => ['value' => (string) $room['id'], 'label' => (string) $room['name']], $rooms),
            ],
            'links' => [
                'components' => auth()->user()?->can('nilai.atur') === true ? url_to('tes.nilai.komponen') : null,
            ],
        ], lang: ['TesNilai', 'Status', 'App']);
    }

    /**
     * @return list<array{label: string, url?: string}>
     */
    public static function breadcrumbs(bool $linkSelf = false): array
    {
        return [
            ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
            ['label' => lang('TesNilai.breadcrumb')],
            $linkSelf ? ['label' => lang('TesNilai.title'), 'url' => url_to('tes.nilai')] : ['label' => lang('TesNilai.title')],
        ];
    }

    /**
     * One session for the list.
     *
     * @param array<string, mixed>                                                 $session  statsRow()
     * @param array{complete: int, draft: int, approved: int, published: int}|null $progress
     *
     * @return array<string, mixed>
     */
    private static function row(array $session, ?array $progress, string $today): array
    {
        $id = (int) $session['id'];

        return [
            'id'       => $id,
            'date'     => (string) $session['test_date'],
            'day'      => TestSchedule::dayLabel((string) $session['test_date']),
            'today'    => (string) $session['test_date'] === $today,
            'time'     => TestSchedule::timeLabel((string) $session['starts_at'], (string) $session['ends_at']),
            'label'    => (string) ($session['label'] ?? ''),
            'room'     => (string) $session['room_name'],
            'seated'   => (int) $session['filled'],
            'present'  => (int) $session['present'] + (int) $session['finished'],
            'complete' => (int) ($progress['complete'] ?? 0),
            'statuses' => [
                TestResultModel::DRAFT     => (int) ($progress[TestResultModel::DRAFT] ?? 0),
                TestResultModel::APPROVED  => (int) ($progress[TestResultModel::APPROVED] ?? 0),
                TestResultModel::PUBLISHED => (int) ($progress[TestResultModel::PUBLISHED] ?? 0),
            ],
            'url' => url_to('tes.nilai.sesi', $id),
        ];
    }
}
