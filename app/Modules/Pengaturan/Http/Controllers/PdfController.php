<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimits;
use App\Platform\Settings\SettingsCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "PDF" (`/pengaturan/pdf`, permission `sistem.pengaturan`, D-224): which engine makes each document
 * (`pdf.engine.<document>`) and the engines tried when it fails (`pdf.fallback`). Only engines in the school's plan
 * (`plan.pdf_engines`) are offered or accepted.
 */
final readonly class PdfController
{
    public function __construct(private SettingsForm $form, private PlanLimits $limits) {}

    public function show(): Response
    {
        $title = Copy::get('PengaturanSistem.pdf.title');
        $fields = $this->fieldMap();
        $engines = $this->allowedEngines();
        $labels = array_combine(
            SettingsCatalogue::PDF_ENGINES,
            array_map(static fn (string $engine): string => Copy::get('PengaturanSistem.pdf.engines.'.$engine), SettingsCatalogue::PDF_ENGINES),
        );

        return Inertia::render('Pengaturan/Pdf', [
            'title' => $title,
            'description' => Copy::get('PengaturanSistem.pdf.description'),
            'breadcrumbs' => Copy::crumbs($title),
            'fields' => $this->form->fields(
                $fields,
                array_fill_keys(array_keys($fields), $labels),
                array_fill_keys(array_keys($fields), $engines),
            ),
            'values' => $this->form->values($fields),
            'engines' => array_map(static fn (string $engine): array => [
                'value' => $engine,
                'label' => $labels[$engine],
                'hint' => Copy::get('PengaturanSistem.pdf.hints.'.$engine),
                'allowed' => in_array($engine, $engines, true),
            ], SettingsCatalogue::PDF_ENGINES),
            'action' => route('pengaturan.pdf.update', absolute: false),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $fields = $this->fieldMap();
        $input = $request->only(array_keys($fields));
        $engines = $this->allowedEngines();

        foreach ($input as $name => $value) {
            if ($name === 'fallback') {
                // The page offers only the plan's engines, so an engine left from an earlier plan is dropped here
                // instead of refusing a value the person cannot see.
                if (is_array($value)) {
                    $input[$name] = array_values(array_filter(
                        $value,
                        static fn (mixed $engine): bool => ! in_array($engine, SettingsCatalogue::PDF_ENGINES, true) || in_array($engine, $engines, true),
                    ));
                }

                continue;
            }

            if (in_array($value, SettingsCatalogue::PDF_ENGINES, true) && ! in_array($value, $engines, true)) {
                throw ValidationException::withMessages([$name => PlanLimitKey::PdfEngines->refusal()]);
            }
        }

        $this->form->save($fields, $input);

        Inertia::flash('success', Copy::get('Pengaturan.saved'));

        return to_route('pengaturan.pdf');
    }

    /**
     * @return array<string, string> form field => catalogue key
     */
    private function fieldMap(): array
    {
        $fields = [];

        foreach (SettingsCatalogue::PDF_DOCUMENTS as $document) {
            $fields['engine_'.$document] = 'pdf.engine.'.$document;
        }

        $fields['fallback'] = 'pdf.fallback';

        return $fields;
    }

    /**
     * @return list<string>
     */
    private function allowedEngines(): array
    {
        return array_values(array_filter(
            SettingsCatalogue::PDF_ENGINES,
            fn (string $engine): bool => $this->limits->allows(PlanLimitKey::PdfEngines, $engine),
        ));
    }
}
