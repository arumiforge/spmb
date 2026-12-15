<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestComponentModel;
use Modules\Tes\Models\TestResultModel;
use Modules\Tes\Models\TestRoomModel;
use Modules\Tes\Models\TestSessionModel;

/**
 * Persetujuan Nilai (overhaul stage 12, D-123), permission nilai.setujui, React page `Tes/NilaiPersetujuan`: the
 * test sessions of the current academic year with, per session, the seated children, how many of them have a
 * value for every active component, and the results per status (draf / disetujui / diumumkan). Filters: date,
 * room and the score state ("ada draf", "menunggu diumumkan", "ada yang diumumkan"). Only results of the year's
 * active components of seated, not cancelled, not deleted registrations count. One session's roster is
 * NilaiPersetujuanSesi.
 */
class NilaiPersetujuan extends BaseController
{
    /**
     * Values of the `nilai` filter => result status a session must have at least one of.
     */
    public const SCORE_FILTER = [
        'ada-draf'      => TestResultModel::DRAFT,
        'ada-disetujui' => TestResultModel::APPROVED,
        'ada-diumumkan' => TestResultModel::PUBLISHED,
    ];

    public function index(): ResponseInterface
    {
        $yearId     = model(AcademicYearModel::class, false)->currentId();
        $components = model(TestComponentModel::class, false)->forYear($yearId, true);
        $active     = array_map(static fn (array $c): int => (int) $c['id'], $components);
        $sessions   = model(TestSessionModel::class, false);
        $dates      = $sessions->datesOfYear($yearId);
        $rooms      = model(TestRoomModel::class, false)->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll();

        $table = TableParams::make()
            ->sortable([
                'tanggal' => 's.test_date, s.starts_at, r.sort_order',
            ], default: 'tanggal')
            ->searchable(['s.label', 'r.name'])
            ->filter('tanggal', 's.test_date', $dates)
            ->filter('ruang', 's.room_id', array_map('intval', array_column($rooms, 'id')))
            ->filter('nilai', static function (BaseBuilder $query, string $value) use ($active): void {
                self::whereHasStatus($query, self::SCORE_FILTER[$value], $active);
            }, array_keys(self::SCORE_FILTER))
            ->tiebreaker('s.id')
            ->fromRequest($this->request);

        return Inertia::render('Tes/NilaiPersetujuan', [
            'title'       => lang('TesNilaiPersetujuan.title'),
            'description' => lang('TesNilaiPersetujuan.subtitle'),
            'breadcrumbs' => self::breadcrumbs(),
            'sessions'    => static function () use ($table, $sessions, $yearId, $active): array {
                $stats = self::stats($yearId, $active);

                return $table->paginate(
                    $sessions->statsBuilder(['academic_year_id' => $yearId]),
                    static fn (array $row): array => self::row(TestSessionModel::statsRow($row), $stats[(int) $row['id']] ?? null),
                );
            },
            'componentCount' => count($components),
            'options'        => [
                'dates' => array_map(static fn (string $d): array => ['value' => $d, 'label' => TestSchedule::dayLabel($d)], $dates),
                'rooms' => array_map(static fn (array $room): array => ['value' => (string) $room['id'], 'label' => (string) $room['name']], $rooms),
            ],
            'links' => [
                'components' => auth()->user()?->can('nilai.atur') ? site_url('admin/pengaturan/nilai') : null,
            ],
        ], lang: ['TesNilaiPersetujuan', 'Tes', 'Status', 'App']);
    }

    /**
     * Score counts per session of a year: seated (not cancelled, not deleted), complete (a value for every
     * active component), and results per status of the active components.
     *
     * @param list<int> $activeComponentIds
     *
     * @return array<int, array{seated: int, complete: int, draft: int, approved: int, published: int}>
     */
    public static function stats(int $yearId, array $activeComponentIds): array
    {
        $db   = db_connect();
        $rows = $db->table('test_assignments a')
            ->select('a.session_id, a.registration_id')
            ->join('test_sessions s', 's.id = a.session_id')
            ->join('registrations r', 'r.id = a.registration_id')
            ->where('s.academic_year_id', $yearId)
            ->where('s.deleted_at', null)
            ->where('r.deleted_at', null)
            ->where('r.status <>', 'cancelled')
            ->get()->getResultArray();

        $out       = [];
        $sessionOf = [];

        foreach ($rows as $row) {
            $sessionOf[(int) $row['registration_id']] = (int) $row['session_id'];
            $out[(int) $row['session_id']] ??= ['seated' => 0, 'complete' => 0, 'draft' => 0, 'approved' => 0, 'published' => 0];
            $out[(int) $row['session_id']]['seated']++;
        }

        if ($sessionOf === [] || $activeComponentIds === []) {
            return $out;
        }

        $filled = [];

        foreach (array_chunk(array_keys($sessionOf), 500) as $chunk) {
            $results = $db->table('test_results')
                ->select('registration_id, status, score, grade')
                ->whereIn('registration_id', $chunk)
                ->whereIn('component_id', $activeComponentIds)
                ->get()->getResultArray();

            foreach ($results as $result) {
                $registrationId = (int) $result['registration_id'];
                $session        = $sessionOf[$registrationId];

                if (isset($out[$session][$result['status']])) {
                    $out[$session][$result['status']]++;
                }

                if ($result['score'] !== null || trim((string) $result['grade']) !== '') {
                    $filled[$registrationId] = ($filled[$registrationId] ?? 0) + 1;
                }
            }
        }

        foreach ($filled as $registrationId => $count) {
            if ($count >= count($activeComponentIds)) {
                $out[$sessionOf[$registrationId]]['complete']++;
            }
        }

        return $out;
    }

    /**
     * @return list<array{label: string, url?: string}>
     */
    public static function breadcrumbs(bool $linkSelf = false): array
    {
        return [
            ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
            ['label' => lang('TesNilaiPersetujuan.breadcrumb')],
            $linkSelf ? ['label' => lang('TesNilaiPersetujuan.title'), 'url' => url_to('tes.nilai.persetujuan')] : ['label' => lang('TesNilaiPersetujuan.title')],
        ];
    }

    /**
     * Sessions with at least one result of the given status (active components, seated registrations).
     *
     * @param list<int> $activeComponentIds
     */
    private static function whereHasStatus(BaseBuilder $query, string $status, array $activeComponentIds): void
    {
        if ($activeComponentIds === []) {
            $query->where('1 = 0', null, false);

            return;
        }

        // Written by hand: a compiled sub-builder would prefix the outer alias `s` as a table name.
        $db  = db_connect();
        $ids = implode(', ', array_map('intval', $activeComponentIds));
        $sub = 'SELECT 1 FROM ' . $db->prefixTable('test_assignments') . ' fa'
            . ' JOIN ' . $db->prefixTable('registrations') . ' fr ON fr.id = fa.registration_id'
            . ' JOIN ' . $db->prefixTable('test_results') . ' ft ON ft.registration_id = fr.id'
            . ' WHERE fa.session_id = s.id AND fr.deleted_at IS NULL AND fr.status <> ' . $db->escape('cancelled')
            . ' AND ft.status = ' . $db->escape($status) . ' AND ft.component_id IN (' . $ids . ')';

        $query->where('EXISTS (' . $sub . ')', null, false);
    }

    /**
     * One table row: the session and its score counts.
     *
     * @param array<string, mixed>                                                              $session withStats() row
     * @param array{seated: int, complete: int, draft: int, approved: int, published: int}|null $stats
     *
     * @return array<string, mixed>
     */
    private static function row(array $session, ?array $stats): array
    {
        $id = (int) $session['id'];
        $stats ??= ['seated' => 0, 'complete' => 0, 'draft' => 0, 'approved' => 0, 'published' => 0];

        return [
            'id'       => $id,
            'date'     => (string) $session['test_date'],
            'day'      => TestSchedule::dayLabel((string) $session['test_date']),
            'time'     => TestSchedule::timeLabel((string) $session['starts_at'], (string) $session['ends_at']),
            'label'    => (string) ($session['label'] ?? ''),
            'room'     => (string) $session['room_name'],
            'seated'   => $stats['seated'],
            'complete' => $stats['complete'],
            'counts'   => [
                'draft'     => $stats['draft'],
                'approved'  => $stats['approved'],
                'published' => $stats['published'],
            ],
            'url' => url_to('tes.nilai.persetujuan.sesi', $id),
        ];
    }
}
