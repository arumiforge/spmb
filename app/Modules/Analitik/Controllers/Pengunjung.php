<?php

declare(strict_types=1);

namespace Modules\Analitik\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use Modules\Analitik\Libraries\VisitStats;

/**
 * Website → Pengunjung (analitik.view), the React page `Analitik/Index` (overhaul
 * stage 10): summary tiles, visitors per day with a 7 / 30 / 90 day switch
 * (?rentang=), the most opened pages of the last 30 days and, for
 * pengaturan.sekolah only, the settings card (footer line, retention); Pimpinan
 * reads the numbers without it. Settings changes are audited as one
 * `settings_updated` event.
 */
class Pengunjung extends BaseController
{
    public const RANGES        = [7, 30, 90];
    public const RETENTION_MIN = 30;
    public const RETENTION_MAX = 3650;

    public function index(): ResponseInterface
    {
        $range = (int) $this->request->getGet('rentang');
        $range = in_array($range, self::RANGES, true) ? $range : 30;
        $stats = new VisitStats();
        $user  = auth()->user();
        $can   = $user !== null && $user->can('pengaturan.sekolah');
        $daily = $stats->daily($range);

        $ranges = [];

        foreach (self::RANGES as $days) {
            $ranges[] = ['days' => $days, 'label' => lang('Analitik.rangeDays', [$days]), 'url' => url_to('analitik') . '?rentang=' . $days, 'active' => $days === $range];
        }

        return Inertia::render('Analitik/Index', [
            'title'       => lang('Analitik.title'),
            'description' => lang('Analitik.intro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => 'Website'],
                ['label' => lang('Analitik.menu')],
            ],
            'today'        => tanggal_indo(Time::today()->toDateString()),
            'totals'       => $stats->totals(),
            'daily'        => array_map(static fn (array $day): array => $day + ['label' => tanggal_indo($day['date'])], $daily),
            'range'        => $range,
            'ranges'       => $ranges,
            'chartSummary' => self::summary($daily, $range),
            'pages'        => array_map(static fn (array $page): array => [
                'path'  => '/' . $page['path'],
                'name'  => $page['name'] ?? lang('Analitik.pageOther'),
                'views' => $page['views'],
            ], $stats->topPages(30, 10)),
            // Settings only for pengaturan.sekolah; Pimpinan and others read the numbers only.
            'canSettings' => $can,
            'settings'    => $can ? [
                'showInFooter'  => (bool) setting('Analitik.showInFooter'),
                'retentionDays' => (int) setting('Analitik.retentionDays'),
            ] : null,
            'limits' => ['retentionMin' => self::RETENTION_MIN, 'retentionMax' => self::RETENTION_MAX],
            'links'  => ['action' => $can ? url_to('analitik.pengaturan') : null],
        ], lang: ['Analitik', 'App']);
    }

    /**
     * The chart's text alternative: the range's visitors and page views and the busiest day.
     *
     * @param list<array{date: string, visitors: int, views: int}> $daily
     */
    public static function summary(array $daily, int $range): string
    {
        $num     = static fn (int $n): string => number_format($n, 0, ',', '.');
        $views   = array_sum(array_column($daily, 'views'));
        $busiest = null;

        foreach ($daily as $day) {
            if ($busiest === null || $day['visitors'] > $busiest['visitors']) {
                $busiest = $day;
            }
        }

        return $views === 0 || $busiest === null
            ? lang('Analitik.chartEmpty', [$range])
            : lang('Analitik.chartSummary', [$range, $num(array_sum(array_column($daily, 'visitors'))), $num($views), tanggal_indo($busiest['date']), $num($busiest['visitors'])]);
    }

    public function update(): RedirectResponse
    {
        $rules = [
            'retentionDays' => [
                'label' => lang('Analitik.retentionDays'),
                'rules' => 'required|is_natural|greater_than_equal_to[' . self::RETENTION_MIN . ']|less_than_equal_to[' . self::RETENTION_MAX . ']',
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $values = [
            'showInFooter'  => (string) $this->request->getPost('showInFooter') === '1',
            'retentionDays' => (int) $this->request->getPost('retentionDays'),
        ];
        $old = [];
        $new = [];

        foreach ($values as $key => $value) {
            $current = setting('Analitik.' . $key);

            if ($current !== $value) {
                $old[$key] = $current;
                $new[$key] = $value;
                setting('Analitik.' . $key, $value);
            }
        }

        if ($new !== []) {
            service('audit')->log('settings_updated', 'settings', 'Analitik', $old, $new, lang('Analitik.settingsAudit'));
        }

        return redirect()->route('analitik')->with('message', lang('Analitik.settingsSaved'));
    }
}
