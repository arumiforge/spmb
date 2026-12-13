<?php

declare(strict_types=1);

namespace Modules\Statistik\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Statistik\Libraries\Angka;
use Modules\Statistik\Libraries\StatistikFilter;
use Modules\Statistik\Libraries\StatistikQuery;
use Modules\Statistik\Libraries\StatistikReport;

/**
 * Laporan → Statistik (laporan.view): applicant statistics for school
 * planning (D-111), filtered by academic year, wave and status, as the React
 * page `Statistik/Index` (overhaul stage 10). Only counts, never names; groups
 * of 1–2 show as "< 3" and their exact number is not sent to the browser. Each
 * section's tables can be downloaded as CSV (laporan.export) with the same
 * filters and view switches. Read only: Pimpinan sees the same page (D-130).
 */
class Statistik extends BaseController
{
    public function index(): ResponseInterface
    {
        $filter = StatistikFilter::fromQuery($this->request->getGet());
        $report = $this->report($filter);
        $totals = $report->totals();
        $user   = auth()->user();
        $export = $user !== null && $user->can('laporan.export');
        $query  = $filter->query();

        $sections = [];

        foreach ($totals['total'] > 0 ? $report->sections() : [] as $section) {
            $sections[] = [
                'id'       => $section['id'],
                'title'    => $section['title'],
                'download' => $export ? url_to('statistik.unduh', $section['id']) . $query : null,
                'cards'    => array_map(self::cardProps(...), $section['cards']),
            ];
        }

        return Inertia::render('Statistik/Index', [
            'title'       => lang('Statistik.title'),
            'description' => lang('Statistik.intro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Statistik.group')],
                ['label' => lang('Statistik.menu')],
            ],
            'filter'   => self::filterProps($filter),
            'tiles'    => self::tiles($totals, $filter),
            'sections' => $sections,
            'links'    => ['index' => url_to('statistik')],
        ], lang: ['Statistik', 'App']);
    }

    /**
     * The filter form: choices, the current values and the view switches that stay when the filters change.
     *
     * @return array<string, mixed>
     */
    public static function filterProps(StatistikFilter $filter): array
    {
        $waves = [['value' => '', 'label' => lang('Statistik.filterWaveAll')]];

        foreach ($filter->waves as $id => $name) {
            $waves[] = ['value' => (string) $id, 'label' => $name];
        }

        $waves[]  = ['value' => 'tanpa', 'label' => lang('Statistik.filterWaveNone')];
        $statuses = [];

        foreach ((array) lang('Statistik.statusOptions') as $value => $label) {
            $statuses[] = ['value' => (string) $value, 'label' => (string) $label];
        }

        return [
            'year'     => $filter->year,
            'wave'     => $filter->wave === null ? '' : (string) $filter->wave,
            'status'   => $filter->status,
            'years'    => $filter->years,
            'waves'    => $waves,
            'statuses' => $statuses,
            'keep'     => (object) array_filter([
                'kab'         => $filter->regency,
                'kec'         => $filter->district,
                'sekolah'     => $filter->schoolMode === 'kecamatan' ? null : $filter->schoolMode,
                'waktu'       => $filter->timeMode,
                'penghasilan' => $filter->incomeParent === 'ayah' ? null : $filter->incomeParent,
            ], static fn (?string $v): bool => $v !== null),
            'filtered'    => $filter->isFiltered(),
            'description' => self::describe($filter),
        ];
    }

    /**
     * The four summary tiles: applicants, online, at school and complete documents.
     *
     * @param array{total: int, online: int, offline: int, complete: int} $totals
     *
     * @return list<array{key: string, label: string, value: array{value: int|null, text: string}, note: string}>
     */
    private static function tiles(array $totals, StatistikFilter $filter): array
    {
        $tiles = [['key' => 'total', 'label' => lang('Statistik.tileTotal'), 'value' => self::number($totals['total']), 'note' => lang('Statistik.filterYear') . ' ' . $filter->year]];

        foreach (['online' => 'tileOnline', 'offline' => 'tileOffline', 'complete' => 'tileComplete'] as $key => $label) {
            $share   = Angka::percent($totals[$key], $totals['total']);
            $tiles[] = ['key' => $key, 'label' => lang('Statistik.' . $label), 'value' => self::number($totals[$key]), 'note' => $share === '' ? '' : lang('Statistik.tileOf', [$share])];
        }

        return $tiles;
    }

    /**
     * A count as the page shows it: the number, or null with "< 3" for a group of 1–2 (D-111), so the exact small
     * number never reaches the browser.
     *
     * @return array{value: int|null, text: string}
     */
    public static function number(int $count): array
    {
        return ['value' => Angka::isHidden($count) ? null : $count, 'text' => Angka::show($count)];
    }

    /**
     * One card of StatistikReport as page props (see Pages/statistik/types.ts): masked counts, percentages, the
     * rows the chart draws ("Lainnya" folded) and a one-sentence summary as the chart's text alternative.
     *
     * @param array<string, mixed> $card
     *
     * @return array<string, mixed>
     */
    public static function cardProps(array $card): array
    {
        $total = (int) $card['total'];
        $props = [
            'id'          => (string) $card['id'],
            'title'       => (string) $card['title'],
            'intro'       => $card['intro'] ?? null,
            'chartTitle'  => (string) ($card['chartTitle'] ?? $card['title']),
            'type'        => (string) $card['type'],
            'wide'        => ! empty($card['wide']),
            'labelHeader' => (string) $card['labelHeader'],
            'noteHeader'  => $card['noteHeader'] ?? null,
            'total'       => self::number($total),
            'switch'      => $card['switch'] ?? null,
            'trail'       => $card['trail'] ?? null,
            'hint'        => $card['hint'] ?? null,
        ];

        if ($card['type'] === 'stacked') {
            $groups = [];

            foreach ($card['groups'] as $group) {
                $groups[] = [
                    'label' => (string) $group['label'],
                    'cells' => array_map(static fn (int $cell): array => self::number($cell) + ['percent' => Angka::percent($cell, (int) $group['count'])], array_map('intval', $group['cells'])),
                    'total' => self::number((int) $group['count']),
                ];
            }

            return $props + [
                'series'    => array_values(array_map('strval', $card['series'])),
                'blankLast' => ! empty($card['blankLast']),
                'groups'    => $groups,
                'rows'      => [],
                'chartRows' => [],
                'summary'   => lang('Statistik.crossSummary', [$card['title'], count($groups)]),
            ];
        }

        $notFilled = lang('Statistik.notFilled');
        $row       = static fn (array $r): array => [
            'label'   => (string) $r['label'],
            'note'    => isset($r['note']) ? (string) $r['note'] : null,
            'url'     => $r['url'] ?? null,
            'short'   => $r['short'] ?? null,
            'muted'   => ! empty($r['muted']) || $r['label'] === $notFilled,
            'percent' => Angka::percent((int) $r['count'], $total),
        ] + self::number((int) $r['count']);

        $ranked = $card['rows'];
        usort($ranked, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);
        $best = array_map(
            static fn (array $r): string => lang('Statistik.chartTopList', [$r['label'], Angka::show((int) $r['count'])]),
            array_slice(array_values(array_filter($ranked, static fn (array $r): bool => $r['count'] > 0)), 0, 3),
        );

        return $props + [
            'rows'      => array_map($row, $card['rows']),
            'chartRows' => array_map($row, StatistikReport::chartRows($card)),
            'summary'   => $total === 0 ? lang('Statistik.chartNoData', [$props['chartTitle']]) : lang('Statistik.chartSummary', [$props['chartTitle'], implode(', ', $best)]),
        ];
    }

    /**
     * CSV of one section (UTF-8 with BOM so spreadsheet programs read the
     * Indonesian text; semicolons would not be needed: values are quoted).
     */
    public function unduh(string $section): ResponseInterface
    {
        if (! in_array($section, StatistikReport::SECTIONS, true)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $filter = StatistikFilter::fromQuery($this->request->getGet());
        $data   = $this->report($filter)->section($section);
        $lines  = [
            [lang('Statistik.title') . ' – ' . $data['title']],
            [lang('Statistik.csvFilters'), self::describe($filter)],
            [lang('Statistik.csvMade'), tanggal_indo(date('Y-m-d H:i:s'), true)],
            [lang('Statistik.privacyText')],
        ];

        foreach ($data['cards'] as $card) {
            $lines[] = [];
            $lines[] = [$card['title'] . (isset($card['chartTitle']) && $card['chartTitle'] !== $card['title'] ? ' – ' . $card['chartTitle'] : '')];
            array_push($lines, ...self::tableLines($card));
        }

        $handle = fopen('php://temp', 'r+b');

        foreach ($lines as $line) {
            fputcsv($handle, $line, ',', '"', '');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        $file = lang('Statistik.csvFile', [$section, str_replace('/', '-', $filter->year)]);

        return $this->response
            ->setContentType('text/csv', 'UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $file . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody("\xEF\xBB\xBF" . $csv);
    }

    private function report(StatistikFilter $filter): StatistikReport
    {
        return new StatistikReport($filter, new StatistikQuery($filter), site_url('admin/statistik'));
    }

    /**
     * Rows of one card's table for the CSV (counts masked like on the page).
     *
     * @param array<string, mixed> $card
     *
     * @return list<list<string>>
     */
    public static function tableLines(array $card): array
    {
        if ($card['type'] === 'stacked') {
            $lines = [[$card['labelHeader'], ...$card['series'], lang('Statistik.colTotal')]];

            foreach ($card['groups'] as $group) {
                $lines[] = [$group['label'], ...array_map(Angka::show(...), $group['cells']), Angka::show($group['count'])];
            }

            return $lines;
        }

        $note  = ! empty($card['noteHeader']);
        $lines = [[$card['labelHeader'], ...($note ? [$card['noteHeader']] : []), lang('Statistik.colCount'), lang('Statistik.colPercent')]];

        foreach ($card['rows'] as $row) {
            $lines[] = [$row['label'], ...($note ? [(string) ($row['note'] ?? '')] : []), Angka::show($row['count']), Angka::percent($row['count'], $card['total'])];
        }

        $lines[] = [lang('Statistik.rowTotal'), ...($note ? [''] : []), Angka::show($card['total']), $card['total'] > 0 ? '100%' : ''];

        return $lines;
    }

    /**
     * "Tahun ajaran 2027/2028 · Semua gelombang · Semua, kecuali yang dibatalkan".
     */
    public static function describe(StatistikFilter $filter): string
    {
        $wave = match (true) {
            $filter->wave === 'tanpa' => lang('Statistik.filterWaveNone'),
            is_int($filter->wave)     => $filter->waves[$filter->wave] ?? '',
            default                   => lang('Statistik.filterWaveAll'),
        };

        return lang('Statistik.filterYear') . ' ' . $filter->year . ' · ' . $wave . ' · ' . lang('Statistik.statusOptions')[$filter->status];
    }
}
