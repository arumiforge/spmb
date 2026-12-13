<?php

declare(strict_types=1);

namespace Modules\Referensi\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Referensi\Libraries\AddressBackfill;
use Modules\Referensi\Libraries\BundledRegions;
use Modules\Referensi\Libraries\RegionInput;
use Throwable;

/**
 * Sekolah Asal → Alamat pendaftar (D-111): the state of the national region
 * list and the one-time matching of earlier, typed applicant addresses
 * (AddressBackfill). A preview shows what would change before anything is saved. React page
 * `Referensi/Alamat` (overhaul stage 10).
 */
class Alamat extends BaseController
{
    public function index(): ResponseInterface
    {
        $available = RegionInput::available();
        $backfill  = new AddressBackfill();
        $preview   = $available && $this->request->getGet('pratinjau') === '1' ? $backfill->run(true) : null;

        try {
            $manifest = (new BundledRegions())->manifest();
        } catch (Throwable) {
            $manifest = null;
        }

        $db     = db_connect();
        $counts = ['total' => 0, 'coded' => 0];

        if ($db->tableExists('students') && $db->fieldExists('village_code', 'students')) {
            $counts['total'] = $db->table('students')->where('deleted_at', null)->countAllResults();
            $counts['coded'] = $db->table('students')->where('deleted_at', null)->where('village_code IS NOT NULL', null, false)->countAllResults();
        }

        $levels = (array) lang('Referensi.regionLevels');

        if (is_array($preview)) {
            $preview['rows'] = array_map(static fn (array $row): array => [
                'number'    => (string) $row['number'],
                'name'      => (string) $row['name'],
                'typed'     => (string) $row['typed'],
                'result'    => (string) $row['result'],
                'status'    => (string) $row['status'],
                'unmatched' => array_map(static fn (string $level): string => (string) ($levels[$level] ?? $level), array_values($row['unmatched'])),
            ], $preview['rows']);
            $preview['limited'] = count($preview['rows']) >= AddressBackfill::REPORT_ROWS;
        }

        return Inertia::render('Referensi/Alamat', [
            'title'       => lang('Referensi.addressTitle'),
            'description' => lang('Referensi.addressIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Referensi.title'), 'url' => url_to('referensi.sekolah')],
                ['label' => lang('Referensi.addressCrumb')],
            ],
            'available' => $available,
            'version'   => (string) setting('Referensi.regionsVersion'),
            'manifest'  => is_array($manifest) ? [
                'provinces' => (int) ($manifest['provinces'] ?? 0),
                'regencies' => (int) ($manifest['regencies'] ?? 0),
                'districts' => (int) ($manifest['districts'] ?? 0),
                'villages'  => (int) ($manifest['villages'] ?? 0),
            ] : null,
            'pending'   => $available ? $backfill->pendingCount() : 0,
            'counts'    => $counts,
            'preview'   => $preview,
            'regionSet' => (string) setting('School.regionCode') !== '',
            'reportMax' => AddressBackfill::REPORT_ROWS,
            'links'     => [
                'index'    => url_to('referensi.alamat'),
                'preview'  => url_to('referensi.alamat') . '?pratinjau=1',
                'run'      => url_to('referensi.alamat'),
                'identity' => url_to('pengaturan.sekolah'),
            ],
        ], lang: ['Referensi', 'App']);
    }

    public function run(): RedirectResponse
    {
        if (! RegionInput::available()) {
            return redirect()->route('referensi.alamat')->with('error', lang('Referensi.addressNoList'));
        }

        $report = (new AddressBackfill())->run(false, $this->request->getPost('mirip') !== '0');

        return redirect()->route('referensi.alamat')->with('message', lang('Referensi.addressDone', [$report['changed'], $report['checked']]));
    }
}
