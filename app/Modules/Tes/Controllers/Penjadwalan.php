<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Tes\Services\Scheduler;

/**
 * Automatic allocation (FR-TEST-02, D-060), React page `Tes/Penjadwalan`: applicants waiting for a seat, the
 * options (wave, start date), a dry-run preview and the run itself after confirmation. The order is fixed
 * (registration order into sessions in time order); Scheduler audits the run.
 * GET /admin/tes/penjadwalan[?gelombang=&mulai=&lihat=1], POST to run (tes.atur).
 */
class Penjadwalan extends BaseController
{
    public function index(): ResponseInterface
    {
        $current   = model(AcademicYearModel::class, false)->currentOrFail();
        $year      = (int) $current['id'];
        $waves     = model(RegistrationWaveModel::class, false)->forYear($year);
        $names     = array_column($waves, 'name', 'id');
        $scheduler = new Scheduler();
        $waveId    = self::waveInput((string) $this->request->getGet('gelombang'), $waves);
        $mulai     = (string) $this->request->getGet('mulai');
        $fromDate  = Scheduler::validDate($mulai) ?? Scheduler::tomorrow();
        $dateError = $mulai !== '' && Scheduler::validDate($mulai) === null;
        $sessions  = $scheduler->openSessions($year, $waveId, $fromDate);
        $counts    = $scheduler->eligibleCounts($year);
        $preview   = null;

        if ($this->request->getGet('lihat') === '1' && ! $dateError) {
            $report  = $scheduler->allocate(['academic_year_id' => $year, 'wave_id' => $waveId, 'from_date' => $fromDate], true);
            $preview = [
                'placed'   => $report['placed'],
                'unplaced' => $report['unplaced'],
                'eligible' => $report['eligible'],
                'sessions' => array_map(static fn (array $s): array => [
                    'id'           => $s['session_id'],
                    'label'        => $s['label'],
                    'sessionLabel' => $s['session_label'] === '' ? null : $s['session_label'],
                    'count'        => $s['count'],
                    'first'        => $s['first_number'],
                    'last'         => $s['last_number'],
                ], $report['sessions']),
                'unplacedNumbers' => $report['unplacedNumbers'],
                'wave'            => $waveId === null ? '' : (string) $waveId,
                'from'            => $fromDate,
                'summary'         => ($waveId === null ? lang('Tes.allWaves') : (string) ($names[$waveId] ?? lang('Tes.allWaves')))
                    . ' · ' . lang('TesPenjadwalan.fromDate') . ' ' . tanggal_indo($fromDate),
            ];
        }

        $perWave = [];

        foreach ($counts as $id => $total) {
            $perWave[] = [
                'label' => $id === '' || ! isset($names[(int) $id]) ? lang('TesPenjadwalan.noWaveApplicants') : (string) $names[(int) $id],
                'count' => $total,
            ];
        }

        return Inertia::render('Tes/Penjadwalan', [
            'title'       => lang('TesPenjadwalan.allocTitle'),
            'description' => lang('TesPenjadwalan.allocIntro', [$current['code']]),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Tes.breadcrumb')],
                ['label' => lang('TesPenjadwalan.allocTitle')],
            ],
            'waves'   => array_map(static fn (array $w): array => ['value' => (string) $w['id'], 'label' => (string) $w['name']], $waves),
            'options' => [
                'wave'      => $waveId === null ? '' : (string) $waveId,
                'from'      => $fromDate,
                'dateError' => $dateError ? lang('TesPenjadwalan.err.dateInvalid') : null,
            ],
            'summary' => [
                'waiting'      => $waveId === null ? array_sum($counts) : ($counts[(string) $waveId] ?? 0),
                'freeSeats'    => array_sum(array_column($sessions, 'free')),
                'openSessions' => count(array_filter($sessions, static fn (array $s): bool => $s['free'] > 0)),
                'fromLabel'    => tanggal_indo($fromDate),
            ],
            'perWave'      => $perWave,
            'eligibleNote' => self::eligibleNote(),
            'preview'      => $preview,
            'links'        => [
                'run'          => url_to('tes.penjadwalan.run'),
                'sessions'     => url_to('tes.sesi'),
                'participants' => url_to('tes.peserta'),
            ],
        ], lang: ['TesPenjadwalan', 'Tes', 'App']);
    }

    public function run(): RedirectResponse
    {
        $year   = model(AcademicYearModel::class, false)->currentId();
        $waves  = model(RegistrationWaveModel::class, false)->forYear($year);
        $waveId = self::waveInput((string) $this->request->getPost('gelombang'), $waves);
        $from   = Scheduler::validDate((string) $this->request->getPost('mulai'));

        if ($from === null) {
            return redirect()->route('tes.penjadwalan')->with('error', lang('TesPenjadwalan.err.dateInvalid'));
        }

        $report = (new Scheduler())->allocate([
            'academic_year_id' => $year,
            'wave_id'          => $waveId,
            'from_date'        => $from,
            'staff_id'         => (int) auth()->id(),
        ]);

        if ($report['placed'] === 0) {
            return redirect()->route('tes.penjadwalan')->with('warning', lang('TesPenjadwalan.allocNothing'));
        }

        $message = $report['unplaced'] > 0
            ? lang('TesPenjadwalan.allocDoneUnplaced', [$report['placed'], $report['unplaced']])
            : lang('TesPenjadwalan.allocDone', [$report['placed']]);

        return redirect()->route('tes.penjadwalan')->with($report['unplaced'] > 0 ? 'warning' : 'message', $message);
    }

    /**
     * "Yang dijadwalkan: pendaftar berstatus Terdaftar atau Terverifikasi dengan berkas lengkap."
     */
    private static function eligibleNote(): string
    {
        $statuses = array_map(static fn (string $s): string => lang('Status.applicant.' . $s), array_values(array_diff((array) setting('Tes.eligibleStatuses'), ['cancelled'])));
        $last     = array_pop($statuses);
        $text     = $statuses === [] ? (string) $last : implode(', ', $statuses) . ' ' . lang('TesPenjadwalan.or') . ' ' . $last;

        return lang('TesPenjadwalan.eligibleNote', [$text, setting('Tes.requireCompleteDocuments') ? lang('TesPenjadwalan.eligibleDocsNote') : '']);
    }

    /**
     * @param list<array<string, mixed>> $waves
     */
    private static function waveInput(string $value, array $waves): ?int
    {
        return in_array($value, array_map('strval', array_column($waves, 'id')), true) ? (int) $value : null;
    }
}
