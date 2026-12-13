<?php

declare(strict_types=1);

namespace Modules\Referensi\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Referensi\Libraries\SchoolImporter;
use RuntimeException;

/**
 * CSV/XLSX import of previous schools with a row-level report (FR-RPT-04). React page `Referensi/Impor`
 * (overhaul stage 10): the report of the last upload comes back as flash data and is shown once.
 */
class Impor extends BaseController
{
    /**
     * Rows with problems kept for the report page.
     */
    private const REPORT_ERRORS = 200;

    private const MAX_BYTES = 5 * 1024 * 1024;

    public function index(): ResponseInterface
    {
        $report = session('import_report');

        return Inertia::render('Referensi/Impor', [
            'title'       => lang('Referensi.importTitle'),
            'description' => lang('Referensi.importIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Referensi.title'), 'url' => url_to('referensi.sekolah')],
                ['label' => lang('Referensi.importCrumb')],
            ],
            'report' => is_array($report) ? $report : null,
            'limits' => ['maxBytes' => self::MAX_BYTES],
            'links'  => [
                'upload'   => url_to('referensi.impor'),
                'template' => url_to('referensi.impor.contoh'),
                'schools'  => url_to('referensi.sekolah'),
            ],
        ], lang: ['Referensi', 'App']);
    }

    public function upload(): RedirectResponse
    {
        $file = $this->request->getFile('berkas');

        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return redirect()->back()->with('errors', ['berkas' => lang('Referensi.importNoFile')]);
        }

        // The file is only read from PHP's temporary upload path, never moved,
        // so the checks are done here instead of the "uploaded" rule.
        if ($file->getError() !== UPLOAD_ERR_OK || ! is_file($file->getTempName())) {
            return redirect()->back()->with('errors', ['berkas' => lang('Referensi.importUnreadable')]);
        }

        if (! in_array(strtolower($file->getClientExtension()), ['csv', 'xlsx', 'txt'], true)) {
            return redirect()->back()->with('errors', ['berkas' => lang('Referensi.importBadType')]);
        }

        if ($file->getSize() > self::MAX_BYTES) {
            return redirect()->back()->with('errors', ['berkas' => lang('Referensi.importFileHelp')]);
        }

        $importer = new SchoolImporter();

        try {
            $rows = $importer->readFile($file->getTempName(), $file->getClientExtension());
        } catch (RuntimeException $e) {
            return redirect()->back()->with('errors', ['berkas' => $e->getMessage()]);
        }

        if ($rows === []) {
            return redirect()->back()->with('errors', ['berkas' => lang('Referensi.importEmpty')]);
        }

        $report = $importer->import($rows, 'import');

        service('audit')->log('schools_imported', 'ref_sekolah', null, null, [
            'source'    => 'import',
            'file'      => mb_substr($file->getClientName(), 0, 100),
            'created'   => $report['created'],
            'updated'   => $report['updated'],
            'unchanged' => $report['unchanged'],
            'failed'    => $report['failed'],
        ], 'Impor sekolah asal dari berkas');

        $totalErrors      = count($report['errors']);
        $report['errors'] = array_slice($report['errors'], 0, self::REPORT_ERRORS);
        $report['more']   = max(0, $totalErrors - self::REPORT_ERRORS);
        $report['file']   = $file->getClientName();

        $redirect = redirect()->route('referensi.impor')
            ->with('import_report', $report)
            ->with('message', lang('Referensi.importDone', [$report['created'], $report['updated'], $report['unchanged']]));

        return $report['failed'] > 0
            ? $redirect->with('warning', lang('Referensi.importHasErrors', [$report['failed']]))
            : $redirect;
    }

    /**
     * Example CSV with the expected columns.
     */
    public function template(): ResponseInterface
    {
        $lines = [
            ['NPSN', 'Nama Sekolah', 'Jenjang', 'Status', 'Provinsi', 'Kabupaten/Kota', 'Kecamatan', 'Desa/Kelurahan', 'Alamat'],
            ['', 'SD Negeri 1 Contoh', 'SD', 'Negeri', 'Jawa Tengah', 'Kab. Kudus', 'Jati', 'Jati Kulon', 'Jl. Contoh No. 1'],
            ['', 'MI NU Contoh', 'MI', 'Swasta', 'Jawa Tengah', 'Kab. Kudus', 'Kota Kudus', '', ''],
        ];

        $handle = fopen('php://temp', 'r+b');

        foreach ($lines as $line) {
            fputcsv($handle, $line, ',', '"', '');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $this->response
            ->setContentType('text/csv', 'UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="contoh-sekolah-asal.csv"')
            ->setBody("\xEF\xBB\xBF" . $csv);
    }
}
