<?php

declare(strict_types=1);

namespace Modules\Kartu\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Kartu\Services\CardAvailability;

/**
 * Card settings (setting('Kartu.*')): availability rule (D-035), header and footer text. React page
 * Kartu/Pengaturan; the client rules are in Pages/settings-schema.ts (same limits as below).
 */
class Pengaturan extends BaseController
{
    /**
     * @var list<string>
     */
    public const FIELDS = ['availableWhen', 'headerText', 'footerNote'];

    public const HEADER_MAX = 80;

    public const FOOTER_MAX = 150;

    public function index(): ResponseInterface
    {
        $values = [];

        foreach (self::FIELDS as $field) {
            $values[$field] = (string) setting('Kartu.' . $field);
        }

        return Inertia::render('Kartu/Pengaturan', [
            'title'       => lang('Kartu.settingsTitle'),
            'description' => lang('Kartu.settingsIntro'),
            'breadcrumbs' => [['label' => lang('App.dashboard'), 'url' => site_url('admin')], ['label' => 'Pengaturan'], ['label' => lang('Kartu.settingsTitle')]],
            'values'      => $values,
            'options'     => CardAvailability::OPTIONS,
            'limits'      => ['headerText' => self::HEADER_MAX, 'footerNote' => self::FOOTER_MAX],
            'action'      => url_to('kartu.pengaturan'),
        ], lang: ['Kartu', 'App']);
    }

    public function update(): RedirectResponse
    {
        $rules = [
            'availableWhen' => ['label' => lang('Kartu.availableWhen'), 'rules' => 'required|in_list[' . implode(',', CardAvailability::OPTIONS) . ']', 'errors' => ['required' => lang('Kartu.availableWhenError'), 'in_list' => lang('Kartu.availableWhenError')]],
            'headerText'    => ['label' => lang('Kartu.headerText'), 'rules' => 'required|max_length[' . self::HEADER_MAX . ']', 'errors' => ['required' => lang('Kartu.headerTextRequired'), 'max_length' => lang('Kartu.tooLong', [self::HEADER_MAX])]],
            'footerNote'    => ['label' => lang('Kartu.footerNote'), 'rules' => 'permit_empty|max_length[' . self::FOOTER_MAX . ']', 'errors' => ['max_length' => lang('Kartu.tooLong', [self::FOOTER_MAX])]],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $old = [];
        $new = [];

        foreach (self::FIELDS as $field) {
            $value   = trim((string) $this->request->getPost($field));
            $current = (string) setting('Kartu.' . $field);

            if ($value !== $current) {
                $old[$field] = $current;
                $new[$field] = $value;
                setting('Kartu.' . $field, $value);
            }
        }

        if ($new !== []) {
            service('audit')->log('settings_updated', 'settings', 'Kartu', $old, $new, 'Pengaturan kartu diubah');
        }

        return redirect()->route('kartu.pengaturan')->with('message', lang('Kartu.saved'));
    }
}
