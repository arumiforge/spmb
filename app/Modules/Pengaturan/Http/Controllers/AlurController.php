<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Actions\SaveFlow;
use App\Modules\Pengaturan\Forms\StandardFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The applicant flow (`/pengaturan/alur`, D-228): the stages in their fixed order with their switches and options.
 * Permission `pengaturan.pendaftaran` on the route group.
 */
final readonly class AlurController
{
    public function show(): Response
    {
        $title = (string) __('PengaturanFormulir.flow.title');

        return Inertia::render('Pengaturan/Alur', [
            'title' => $title,
            'description' => (string) __('PengaturanFormulir.flow.description'),
            'stages' => StandardFlow::current()['stages'],
            'fixed' => array_keys(array_filter(StandardFlow::STAGES, static fn (array $stage): bool => ! $stage['optional'])),
            'breadcrumbs' => [['label' => (string) __('Pengaturan.crumb')], ['label' => $title]],
        ]);
    }

    public function update(Request $request, SaveFlow $save): RedirectResponse
    {
        $save->handle(['stages' => $request->input('stages')]);
        Inertia::flash('success', (string) __('PengaturanFormulir.flow.saved'));

        return to_route('pengaturan.alur');
    }
}
