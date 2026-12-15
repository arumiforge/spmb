<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Controllers;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Modules\Pengumuman\Services\ResultAudience;
use Modules\Pengumuman\Services\ResultDecider;
use Modules\Pengumuman\Services\ResultQuery;
use Modules\Tes\Libraries\PublishedScores;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestSessionModel;

/**
 * Hasil Seleksi (overhaul stage 13, D-124, D-156), permission pengumuman.kelola, React page
 * `Pengumuman/HasilSeleksi`: the registrations of the current academic year (not cancelled) with their
 * admission result, filters (wave, class, test session, outcome, result status, announcement), search, the
 * score summary from test_summaries (Tes on), counts for the filter, and the result announcements of the year
 * with how many results each holds. Decisions and the approver's actions post to HasilSeleksiAksi.
 */
class HasilSeleksi extends BaseController
{
    public function index(): ResponseInterface
    {
        $context = self::context();
        $query   = $context['query'];
        $table   = $context['table']->fromRequest($this->request);
        $user    = auth()->user();
        $approve = $user?->can('pengumuman.setujui') === true;
        $year    = $context['year'];

        $response = Inertia::render('Pengumuman/HasilSeleksi', [
            'title'       => lang('HasilSeleksi.title'),
            'description' => $year === null ? lang('HasilSeleksi.noYear') : lang('HasilSeleksi.subtitle', [$year['code']]),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('HasilSeleksi.breadcrumb')],
                ['label' => lang('HasilSeleksi.title')],
            ],
            'results' => static function () use ($table, $query): array {
                $result           = $table->paginate($query->builder(), static fn (array $row): array => self::row($row, $query));
                $result['counts'] = $query->counts($table);

                return $result;
            },
            'year'    => $year === null ? null : ['code' => (string) $year['code']],
            'options' => [
                'waves'    => array_map(static fn (array $w): array => ['value' => (string) $w['id'], 'label' => (string) $w['name']], $context['waves']),
                'classes'  => array_map(static fn (array $c): array => ['value' => (string) $c['id'], 'label' => (string) $c['name'], 'active' => (int) $c['is_active'] === 1], $context['classes']),
                'sessions' => array_map(static fn (array $s): array => ['value' => (string) $s['id'], 'label' => self::sessionLabel($s)], $context['sessions']),
                'outcomes' => array_map(static fn (string $code, string $label): array => ['value' => $code, 'label' => $label, 'placed' => ResultDecider::isPlaced($code)], array_keys($context['outcomes']), $context['outcomes']),
            ],
            'announcements' => $approve ? array_map(self::announcement(...), $context['announcements']) : [],
            'show'          => ['scores' => $query->tes()],
            'can'           => ['decide' => true, 'approve' => $approve],
            'limits'        => ['note' => AdmissionResultModel::NOTE_MAX, 'reasonMin' => ResultDecider::REASON_MIN, 'reasonMax' => ResultDecider::REASON_MAX],
            'links'         => [
                'decide'        => url_to('hasil-seleksi.tetapkan'),
                'approve'       => $approve ? url_to('hasil-seleksi.setujui') : null,
                'reopen'        => $approve ? url_to('hasil-seleksi.buka') : null,
                'attach'        => $approve ? url_to('hasil-seleksi.masukkan') : null,
                'announcements' => $approve ? site_url('admin/pengumuman') : null,
                'settings'      => $approve ? url_to('hasil-seleksi.pengaturan') : null,
            ],
        ], lang: ['HasilSeleksi', 'Status', 'App']);

        // Personal data and decisions: never cached by the browser or a proxy.
        return $response->setHeader('Cache-Control', 'private, no-store');
    }

    /**
     * Everything the list and the bulk actions share: the current year, its waves, classes, sessions, the
     * outcomes, the result announcements, the query and its table parameters (not yet read from a request).
     *
     * @return array{year: array<string, mixed>|null, yearId: int, waves: list<array<string, mixed>>, classes: list<array<string, mixed>>, sessions: list<array<string, mixed>>, outcomes: array<string, string>, announcements: list<array<string, mixed>>, query: ResultQuery, table: TableParams}
     */
    public static function context(): array
    {
        $year     = model(AcademicYearModel::class, false)->current();
        $yearId   = (int) ($year['id'] ?? 0);
        $tes      = service('modules')->isEnabled('Tes');
        $waves    = $yearId === 0 ? [] : model(RegistrationWaveModel::class, false)->forYear($yearId);
        $classes  = model(ClassTypeModel::class, false)->orderBy('sort_order', 'ASC')->orderBy('code', 'ASC')->findAll();
        $sessions = $tes && $yearId !== 0 ? model(TestSessionModel::class, false)->withStats(['academic_year_id' => $yearId]) : [];
        $outcomes = ResultDecider::outcomes();
        $audience = (new ResultAudience($yearId))->announcements();
        $query    = new ResultQuery($yearId, $tes);
        $table    = $query->table(
            array_map(static fn (array $w): int => (int) $w['id'], $waves),
            array_map(static fn (array $c): int => (int) $c['id'], $classes),
            array_map(static fn (array $s): int => (int) $s['id'], $sessions),
            array_keys($outcomes),
            array_map(static fn (array $a): int => (int) $a['id'], $audience),
        );

        return [
            'year'          => $year,
            'yearId'        => $yearId,
            'waves'         => $waves,
            'classes'       => $classes,
            'sessions'      => $sessions,
            'outcomes'      => $outcomes,
            'announcements' => $audience,
            'query'         => $query,
            'table'         => $table,
        ];
    }

    /**
     * One table row.
     *
     * @param array<string, mixed> $row ResultQuery::builder() row
     *
     * @return array<string, mixed>
     */
    private static function row(array $row, ResultQuery $query): array
    {
        $result = null;

        if ($row['result_id'] !== null) {
            $announcement = $row['announcement_title'] === null ? null : [
                'id'      => (int) $row['announcement_id'],
                'title'   => (string) $row['announcement_title'],
                'visible' => AnnouncementModel::isVisible(['status' => $row['announcement_status'], 'publish_at' => $row['announcement_publish_at']], $query->now()),
            ];
            $result = [
                'id'            => (int) $row['result_id'],
                'outcome'       => (string) $row['outcome'],
                'outcomeLabel'  => AdmissionResultModel::outcomeLabel((string) $row['outcome']),
                'placedClassId' => $row['placed_class_id'] === null ? null : (int) $row['placed_class_id'],
                'placedClass'   => $row['placed_class_name'] === null ? null : (string) $row['placed_class_name'],
                'note'          => $row['note'] === null || trim((string) $row['note']) === '' ? null : (string) $row['note'],
                'status'        => (string) $row['admission_status'],
                'announcement'  => $announcement,
            ];
        }

        $score = null;

        if ($query->tes() && $row['score_status'] !== null) {
            $score = [
                'total'         => $row['score_total'] === null ? null : PublishedScores::number($row['score_total']),
                'weightedTotal' => $row['score_weighted'] === null ? null : PublishedScores::number($row['score_weighted']),
                'status'        => (string) $row['score_status'],
            ];
        }

        return [
            'id'          => (int) $row['id'],
            'number'      => (string) $row['registration_number'],
            'name'        => (string) $row['full_name'],
            'classTypeId' => (int) $row['class_type_id'],
            'className'   => (string) $row['class_name'],
            'waveName'    => (string) $row['wave_name'],
            'session'     => $query->tes() && ($row['session_id'] ?? null) !== null ? self::sessionLabel([
                'label'     => $row['session_label'],
                'test_date' => $row['session_date'],
                'room_name' => $row['room_name'],
            ]) : null,
            'score'  => $score,
            'result' => $result,
            'url'    => site_url('admin/pendaftar/' . (int) $row['id']),
        ];
    }

    /**
     * "Sesi 1 · Sabtu, 12 Juni 2027 · Ruang 1".
     *
     * @param array<string, mixed> $session
     */
    private static function sessionLabel(array $session): string
    {
        return implode(' · ', array_filter([
            trim((string) ($session['label'] ?? '')),
            empty($session['test_date']) ? '' : TestSchedule::dayLabel((string) $session['test_date']),
            trim((string) ($session['room_name'] ?? '')),
        ], static fn (string $part): bool => $part !== ''));
    }

    /**
     * @param array<string, mixed> $row ResultAudience::announcements() row
     *
     * @return array<string, mixed>
     */
    private static function announcement(array $row): array
    {
        helper('ui');

        return [
            'id'        => (int) $row['id'],
            'title'     => (string) $row['title'],
            'status'    => (string) $row['status'],
            'publishAt' => empty($row['publish_at']) ? null : tanggal_indo((string) $row['publish_at'], true),
            'visible'   => (bool) $row['visible'],
            'attached'  => (int) $row['attached'],
        ];
    }
}
