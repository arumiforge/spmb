<?php

declare(strict_types=1);

namespace Modules\Pengaturan\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use App\Libraries\ServerCheck;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Server condition (Super Admin, D-101): upload limits, PHP settings, extensions,
 * disk, database and app facts. Read-only.
 */
class Server extends BaseController
{
    /**
     * React page `Pengaturan/Server`. Technical words are fine here: only Super Admin sees it.
     */
    public function index(): ResponseInterface
    {
        $report   = (new ServerCheck())->report();
        $sections = [];

        foreach ($report as $key => $rows) {
            $sections[] = [
                'key'  => (string) $key,
                'rows' => array_map(static fn (array $row): array => [
                    'label'  => (string) $row['label'],
                    'value'  => (string) $row['value'],
                    'status' => (string) $row['status'],
                    'hint'   => isset($row['hint']) && $row['hint'] !== '' ? (string) $row['hint'] : null,
                ], $rows),
            ];
        }

        $maxUpload = ServerCheck::maxUploadBytes();

        return Inertia::render('Pengaturan/Server', [
            'title'       => lang('Pengaturan.serverTitle'),
            'description' => lang('Pengaturan.serverIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('App.navSettings')],
                ['label' => lang('Pengaturan.serverTitle')],
            ],
            'sections'  => $sections,
            'overall'   => ServerCheck::overall($report),
            'maxUpload' => $maxUpload === 0 ? lang('Pengaturan.serverUnlimited') : ServerCheck::formatBytes($maxUpload),
        ], lang: ['Pengaturan', 'App']);
    }
}
