<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Http\Controllers;

use App\Http\Frontend\SchoolBranding;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use App\Modules\Situs\Data\BerandaSectionData;
use App\Modules\Situs\Staff\Actions\SaveBeranda;
use App\Modules\Situs\Staff\Support\Crumbs;
use App\Modules\Situs\Staff\Support\HomeSections;
use App\Modules\Situs\Staff\Support\SettingLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Beranda" (`situs.kelola`, D-237, D-264): which sections the public home page shows, in which order and with which
 * texts, and how the page looks in search results.
 */
final readonly class BerandaController
{
    public function __construct(private SettingsForm $form, private SettingLinks $links) {}

    public function show(): Response
    {
        $values = $this->form->values(SaveBeranda::FIELDS);
        $school = SchoolBranding::current()->name();

        return Inertia::render('Situs/Staff/Beranda', [
            ...Crumbs::page('beranda', 'SitusTampilan'),
            'values' => [...$values, 'sections' => HomeSections::rows($values['sections'])],
            'standard' => HomeSections::standard(),
            'sectionMax' => BerandaSectionData::MAX,
            'searchDefaults' => [
                'title' => $school,
                'description' => Copy::get('SitusSeo.pages.beranda.description', ['school' => $school]),
            ],
            'heroLinks' => $this->links->for(['pengaturan.tampilan', 'pengaturan.sekolah']),
            'publicUrl' => route('beranda', absolute: false),
        ]);
    }

    public function update(Request $request, SaveBeranda $save): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->only(array_keys(SaveBeranda::FIELDS));
        $save->handle($input);
        Inertia::flash('success', Copy::get('SitusTampilan.beranda.saved'));

        return to_route('situs-admin.beranda');
    }
}
