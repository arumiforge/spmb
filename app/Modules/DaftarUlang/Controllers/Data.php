<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\DaftarUlang\Services\ReregistrationList;
use Modules\DaftarUlang\Services\ReregistrationStats;

/**
 * Data Daftar Ulang (overhaul stage 15, D-160), permission daftar-ulang.view, React page `DaftarUlang/Data`: the
 * children who may re-register (Libraries\Eligibility) in one academic year, with filters, search, server paging
 * and sort, the counts per re-registration status, and the Excel download (DataUnduh). A row opens the workspace
 * for users with daftar-ulang.proses. Interview status only, never answers or income (D-126).
 */
class Data extends BaseController
{
    public function index(): ResponseInterface
    {
        $context = ReregistrationList::context($this->request);
        $year    = $context['year'];
        $list    = $context['list'];
        $table   = $context['table'];
        $process = auth()->user()?->can('daftar-ulang.proses') === true;
        $index   = url_to('daftar-ulang.data');

        $response = Inertia::render('DaftarUlang/Data', [
            'title'       => lang('DaftarUlangData.title'),
            'description' => $year === null ? lang('DaftarUlangData.noYear') : lang('DaftarUlangData.intro', [$year['code']]),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('DaftarUlangData.breadcrumb')] + ($process ? ['url' => site_url('admin/daftar-ulang')] : []),
                ['label' => lang('DaftarUlangData.title')],
            ],
            'reregistrations' => static fn (): array => $table->paginate($list->builder(), static fn (array $row): array => self::row($row, $process)),
            'counts'          => static function () use ($list, $year, $index): array {
                $counts = (new ReregistrationStats($list))->counts();
                $base   = $year === null ? [] : ['tahun' => (int) $year['id']];

                return [
                    'total'         => $counts['total'],
                    'interviewDone' => $counts['interviewDone'],
                    'statuses'      => array_map(static fn (string $status, int $count): array => [
                        'value' => $status,
                        'count' => $count,
                        'url'   => $index . '?' . http_build_query($base + ['filter' => ['status' => $status]]),
                    ], array_keys($counts['statuses']), $counts['statuses']),
                ];
            },
            'years' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'], 'code' => (string) $row['code'], 'isCurrent' => (int) $row['is_current'] === 1,
            ], $context['years']),
            'year'    => $year === null ? null : ['id' => (int) $year['id'], 'code' => (string) $year['code']],
            'options' => [
                'waves'   => array_map(static fn (array $w): array => ['value' => (string) $w['id'], 'label' => (string) $w['name']], $context['waves']),
                'classes' => array_map(static fn (array $c): array => ['value' => (string) $c['id'], 'label' => (string) $c['name']], $context['classes']),
            ],
            'links' => [
                'index'  => $index,
                'export' => url_to('daftar-ulang.data.unduh'),
                'lookup' => $process ? site_url('admin/daftar-ulang') : null,
            ],
        ], lang: ['DaftarUlangData', 'Status', 'App']);

        // Personal data: never cached by the browser or a proxy.
        return $response->setHeader('Cache-Control', 'private, no-store');
    }

    /**
     * One table row.
     *
     * @param array<string, mixed> $row ReregistrationList::builder() row
     *
     * @return array<string, mixed>
     */
    private static function row(array $row, bool $process): array
    {
        return [
            'id'                   => (int) $row['id'],
            'number'               => (string) $row['registration_number'],
            'name'                 => (string) $row['full_name'],
            'className'            => (string) $row['class_name'],
            'waveName'             => (string) $row['wave_name'],
            'status'               => (string) $row['reregistration_status'],
            'administrationStatus' => (string) $row['administration_status'],
            'interviewStatus'      => (string) $row['interview_status'],
            'paymentStatus'        => (string) $row['payment_status'],
            'equipmentStatus'      => (string) $row['equipment_status'],
            'confirmedAt'          => empty($row['confirmed_at']) ? null : tanggal_indo((string) $row['confirmed_at'], true),
            'proofNumber'          => $row['proof_number'] === null ? null : (string) $row['proof_number'],
            'url'                  => $process ? site_url('admin/daftar-ulang/' . (int) $row['id']) : null,
        ];
    }
}
