<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Http\Controllers;

use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use App\Modules\Situs\Staff\Actions\SaveHalaman;
use App\Modules\Situs\Staff\Support\Crumbs;
use App\Modules\Situs\Staff\Support\SettingLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Persyaratan dan jadwal" (`situs.kelola`, D-264): the opening text of both public pages. Everything else on them
 * comes from the registration settings, linked for staff who may open those.
 */
final readonly class HalamanController
{
    public function __construct(private SettingsForm $form, private SettingLinks $links) {}

    public function show(): Response
    {
        return Inertia::render('Situs/Staff/Halaman', [
            ...Crumbs::page('halaman', 'SitusTampilan'),
            'values' => $this->form->values(SaveHalaman::FIELDS),
            'requirements' => [
                'standard' => Copy::get('SitusPersyaratan.lead'),
                'publicUrl' => route('situs.persyaratan', absolute: false),
                'links' => $this->links->for(['pengaturan.kelas', 'pengaturan.jenis-dokumen', 'pengaturan.alur']),
            ],
            'schedule' => [
                'standard' => Copy::get('SitusJadwal.intro'),
                'publicUrl' => route('situs.jadwal', absolute: false),
                'links' => $this->links->for(['pengaturan.gelombang']),
            ],
        ]);
    }

    public function update(Request $request, SaveHalaman $save): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->only(array_keys(SaveHalaman::FIELDS));
        $save->handle($input);
        Inertia::flash('success', Copy::get('SitusTampilan.halaman.saved'));

        return to_route('situs-admin.halaman');
    }
}
