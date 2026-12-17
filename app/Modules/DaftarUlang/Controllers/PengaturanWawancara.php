<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Modules\DaftarUlang\Services\IncomeRules;
use Modules\DaftarUlang\Services\InterviewLists;

/**
 * Pengaturan → Wawancara (overhaul stage 15, D-126), permission pengaturan.pendaftaran, React page
 * `DaftarUlang/PengaturanWawancara`: the three lists of the interview (Pekerjaan, Pendidikan, Rentang Penghasilan
 * with optional lower and upper amounts). Each list is saved on its own: add, rename, order (the posted order),
 * switch on or off, and delete a row only while no interview uses it (soft delete); a row in use is switched off
 * instead. Writes go through the audited list models (Services\InterviewLists).
 *
 * Input: `list` (pekerjaan | pendidikan | penghasilan) and `rows[<n>][id|label|min|max|active]` in display order
 * (no id = new row). Field errors come back as `errors` (`rows`, `rows.<n>.<field>`) with the list's slug in the
 * flash `list`, so the page shows them under the right list.
 */
class PengaturanWawancara extends BaseController
{
    public function index(): ResponseInterface
    {
        $lists = [];

        foreach (array_keys(InterviewLists::LISTS) as $list) {
            $lists[] = [
                'key'        => $list,
                'title'      => lang('Wawancara.settings.lists.' . $list),
                'help'       => lang('Wawancara.settings.listHelp.' . $list),
                'hasAmounts' => InterviewLists::hasAmounts($list),
                'rows'       => InterviewLists::rows($list),
            ];
        }

        return Inertia::render('DaftarUlang/PengaturanWawancara', [
            'title'       => lang('Wawancara.settings.title'),
            'description' => lang('Wawancara.settings.intro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Wawancara.settings.breadcrumb')],
                ['label' => lang('Wawancara.settings.title')],
            ],
            'lists'     => $lists,
            'errorList' => session()->getFlashdata('list'),
            'limits'    => ['label' => InterviewLists::LABEL_MAX, 'rows' => InterviewLists::MAX_ROWS, 'amount' => IncomeRules::AMOUNT_MAX],
            'links'     => ['action' => url_to('daftar-ulang.pengaturan-wawancara')],
        ], lang: ['Wawancara', 'App']);
    }

    public function update(): RedirectResponse
    {
        $list = is_string($this->request->getPost('list')) ? $this->request->getPost('list') : '';

        if (! InterviewLists::exists($list)) {
            return $this->back()->with('error', lang('Wawancara.settings.unknownList'));
        }

        $rows    = $this->request->getPost('rows');
        $checked = InterviewLists::check($list, is_array($rows) ? array_values($rows) : []);
        $title   = lang('Wawancara.settings.lists.' . $list);

        if ($checked['errors'] !== []) {
            return $this->back()->with('errors', $checked['errors'])->with('list', $list);
        }

        try {
            $changes = InterviewLists::save($list, $checked['rows']);
        } catch (DomainException $e) {
            return $this->back()->with('error', $e->getMessage())->with('errors', ['rows' => $e->getMessage()])->with('list', $list);
        }

        return $this->back()->with('message', $changes === 0 ? lang('Wawancara.settings.unchanged') : lang('Wawancara.settings.saved', [mb_strtolower($title)]));
    }

    private function back(): RedirectResponse
    {
        return redirect()->route('daftar-ulang.pengaturan-wawancara');
    }
}
