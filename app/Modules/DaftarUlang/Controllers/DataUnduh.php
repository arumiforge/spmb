<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\DaftarUlang\Services\ReregistrationExport;
use Modules\DaftarUlang\Services\ReregistrationList;
use Modules\Pendaftaran\Services\RegistrationExport;

/**
 * GET admin/daftar-ulang/data/unduh (daftar-ulang.view, overhaul stage 15, D-160): the XLSX of every child Data
 * Daftar Ulang shows for the same year, filters, search and sort. Identity and statuses only: no income,
 * occupation, education, dependants or interview answers (D-126). The download is written to the audit log.
 */
class DataUnduh extends BaseController
{
    public function index(): ResponseInterface
    {
        $context = ReregistrationList::context($this->request);
        $year    = $context['year'];
        $table   = $context['table'];

        $builder = $context['list']->builder();
        $table->applyWhere($builder);
        $table->applySort($builder);

        $export = new ReregistrationExport();
        $rows   = $export->rows($builder);
        $bytes  = RegistrationExport::xlsx($export->spreadsheet($rows));

        service('audit')->log('reregistrations_exported', 'reregistrations', null, null, [
            'filters' => [
                'tahun'  => $year['code'] ?? null,
                'q'      => $table->search(),
                'filter' => $table->filters(),
                'sort'   => $table->sort(),
            ],
            'rows' => count($rows),
        ], lang('DaftarUlangData.export.audit'));

        $name = lang('DaftarUlangData.export.file') . '-' . str_replace('/', '-', (string) ($year['code'] ?? '')) . '-' . date('Ymd-Hi') . '.xlsx';

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($bytes);
    }
}
