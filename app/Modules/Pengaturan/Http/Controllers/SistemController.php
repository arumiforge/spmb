<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use App\Platform\Settings\SettingsCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Sistem" (`/pengaturan/sistem`, permission `sistem.pengaturan`, D-224): every school setting whose catalogue
 * permission is `sistem.pengaturan`, except the PDF engines (own page), grouped by the first part of the key.
 * A setting added to the catalogue later shows up here by itself.
 *
 * Secrets are write-only: the page only learns whether one is filled; an empty field keeps it, `forget[]` clears it.
 * Form field names are the keys with `.` replaced by `__`, because the form library reads dots as nesting.
 */
final readonly class SistemController
{
    /** Settings with their own page. */
    private const array EXCLUDED_PREFIXES = ['pdf.'];

    public function __construct(private SettingsForm $form) {}

    public function show(): Response
    {
        $title = Copy::get('PengaturanSistem.system.title');
        $fields = $this->fieldMap();
        $described = $this->form->fields($fields, $this->choiceLabels($fields));
        $groups = [];

        foreach ($described as $field) {
            $prefix = strstr($field['key'], '.', true) ?: $field['key'];
            $groups[$prefix] ??= [
                'id' => $prefix,
                'title' => Lang::has('PengaturanSistem.groups.'.$prefix.'.title')
                    ? Copy::get('PengaturanSistem.groups.'.$prefix.'.title')
                    : $prefix,
                'description' => Lang::has('PengaturanSistem.groups.'.$prefix.'.description')
                    ? Copy::get('PengaturanSistem.groups.'.$prefix.'.description')
                    : null,
                'fields' => [],
            ];
            $groups[$prefix]['fields'][] = $field;
        }

        return Inertia::render('Pengaturan/Sistem', [
            'title' => $title,
            'description' => Copy::get('PengaturanSistem.system.description'),
            'breadcrumbs' => Copy::crumbs($title),
            'groups' => array_values($groups),
            'values' => $this->form->values($fields),
            'action' => route('pengaturan.sistem.update', absolute: false),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $fields = $this->fieldMap();
        $request->validate(['forget' => ['array'], 'forget.*' => ['string']]);

        /** @var list<string> $forget */
        $forget = array_values(array_filter($request->array('forget'), is_string(...)));

        $this->form->save($fields, $request->only(array_keys($fields)), $forget);

        Inertia::flash('success', Copy::get('Pengaturan.saved'));

        return to_route('pengaturan.sistem');
    }

    /**
     * @return array<string, string> form field => catalogue key
     */
    private function fieldMap(): array
    {
        $fields = [];

        foreach ($this->form->definitionsFor(SettingsCatalogue::SUPER_ADMIN) as $definition) {
            foreach (self::EXCLUDED_PREFIXES as $prefix) {
                if (str_starts_with($definition->key, $prefix)) {
                    continue 2;
                }
            }

            $fields[str_replace('.', '__', $definition->key)] = $definition->key;
        }

        return $fields;
    }

    /**
     * Friendly names for choices that have one in the language file (`PengaturanSistem.choices.<key>.<choice>`).
     *
     * @param  array<string, string>  $fields
     * @return array<string, array<string, string>>
     */
    private function choiceLabels(array $fields): array
    {
        $labels = [];

        foreach ($fields as $name => $key) {
            $choices = Lang::get('PengaturanSistem.choices.'.$key);

            if (! is_array($choices)) {
                continue;
            }

            foreach ($choices as $choice => $label) {
                if (is_string($label)) {
                    $labels[$name][(string) $choice] = $label;
                }
            }
        }

        return $labels;
    }
}
