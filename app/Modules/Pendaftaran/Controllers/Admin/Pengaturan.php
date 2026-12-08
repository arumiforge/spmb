<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Controllers\Admin\Concerns\SettingsPage;
use Modules\Pendaftaran\Libraries\FormFields;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Services\RegistrationNumber;

/**
 * Registration settings (setting('Pendaftaran.*')): the online switch, the number format with its
 * tokens (D-117) and scope, how much of the current year's sequence is used, and how each form field is
 * asked (FormFields, D-037, D-120). React page `Pendaftaran/Pengaturan/Pendaftaran`; the browser shows a
 * live preview of the number, the server still checks the format (RegistrationNumber::isValidFormat).
 */
class Pengaturan extends BaseController
{
    use SettingsPage;

    public function index(): ResponseInterface
    {
        $year   = model(AcademicYearModel::class)->current();
        $class  = model(ClassTypeModel::class)->active()[0] ?? null;
        $fields = new FormFields();
        $list   = [];

        foreach (FormFields::keys() as $field) {
            $list[] = [
                'key'     => $field,
                'label'   => FormFields::label($field),
                'section' => FormFields::section($field),
                'core'    => FormFields::isCore($field),
                'modes'   => FormFields::allowedModes($field),
                'default' => FormFields::defaultMode($field),
            ];
        }

        return Inertia::render('Pendaftaran/Pengaturan/Pendaftaran', [
            'title'       => lang('Pendaftaran.registrationSettings.title'),
            'description' => lang('Pendaftaran.registrationSettings.intro'),
            'breadcrumbs' => $this->breadcrumbs('Formulir dan Nomor'),
            'values'      => [
                'onlineOpen'   => (bool) setting('Pendaftaran.onlineOpen'),
                'numberFormat' => (string) setting('Pendaftaran.numberFormat'),
                'numberScope'  => setting('Pendaftaran.numberScope') === 'never' ? 'never' : 'year',
                'fields'       => $fields->configurableMap(),
            ],
            'fields'      => $list,
            'sections'    => FormFields::SECTIONS,
            'parentNames' => FormFields::PARENT_NAMES,
            'sample'      => [
                'year'  => (string) ($year['code'] ?? AcademicYearModel::currentCode()),
                'wave'  => 1,
                'class' => (int) ($class['code'] ?? 1),
            ],
            'usage'       => $year === null ? null : (new RegistrationNumber())->usage((int) $year['id']),
            'action'      => url_to('pengaturan.pendaftaran'),
        ], lang: ['Pendaftaran', 'App']);
    }

    public function update(): RedirectResponse
    {
        $rules = [
            'numberFormat' => ['label' => lang('Pendaftaran.registrationSettings.numberFormat'), 'rules' => 'required|max_length[40]', 'errors' => ['required' => lang('Pendaftaran.registrationSettings.problems.empty')]],
            'numberScope'  => ['label' => lang('Pendaftaran.registrationSettings.numberScope'), 'rules' => 'required|in_list[year,never]', 'errors' => ['required' => lang('Pendaftaran.registrationSettings.numberScopeInvalid'), 'in_list' => lang('Pendaftaran.registrationSettings.numberScopeInvalid')]],
        ];

        if (! $this->validate($rules)) {
            return $this->backWithErrors($this->validator->getErrors());
        }

        $format          = trim((string) $this->request->getPost('numberFormat'));
        [$modes, $errors] = FormFields::check((array) $this->request->getPost('fields'));

        if (! RegistrationNumber::isValidFormat($format)) {
            $errors['numberFormat'] = lang('Pendaftaran.registrationSettings.numberFormatInvalid');
        }

        if ($errors !== []) {
            return $this->backWithErrors($errors);
        }

        $values = [
            'onlineOpen'   => $this->flag('onlineOpen') === 1,
            'numberFormat' => $format,
            'numberScope'  => (string) $this->request->getPost('numberScope'),
            'formFields'   => $modes,
        ];
        $old = [];
        $new = [];

        foreach ($values as $key => $value) {
            $current = $key === 'formFields' ? (new FormFields())->configurableMap() : setting('Pendaftaran.' . $key);

            if ($current !== $value || ($key === 'formFields' && setting('Pendaftaran.formFields') === [])) {
                if ($current !== $value) {
                    $old[$key] = $current;
                    $new[$key] = $value;
                }

                setting('Pendaftaran.' . $key, $value);
            }
        }

        if ($new !== []) {
            service('audit')->log('settings_updated', 'settings', 'Pendaftaran', $old, $new, 'Pengaturan pendaftaran diubah');
        }

        return redirect()->route('pengaturan.pendaftaran')->with('message', lang('Pendaftaran.registrationSettings.saved'));
    }
}
