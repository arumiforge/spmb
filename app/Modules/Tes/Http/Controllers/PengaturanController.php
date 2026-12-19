<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Pengaturan Tes" (`/pengaturan/tes`, permission `tes.atur`, D-060, D-062): which applicants are scheduled (their
 * status, and whether their documents must be complete), whether applicants see their schedule, and the instructions
 * shown with it in three languages. Saved through SettingsForm (catalogue rules, audited). At least one status must
 * stay ticked: an empty list would silently bring back the default, so it is refused here.
 */
final readonly class PengaturanController
{
    public const array FIELDS = [
        'eligible_statuses' => 'tes.eligible_statuses',
        'require_complete_documents' => 'tes.require_complete_documents',
        'schedule_visible' => 'tes.schedule_visible',
        'instructions' => 'tes.instructions',
    ];

    public function __construct(private SettingsForm $form) {}

    public function show(): Response
    {
        $title = Copy::get('TesPengaturan.title');
        $statuses = [];

        foreach ([RegistrationStatus::Registered, RegistrationStatus::Verified] as $status) {
            $statuses[$status->value] = Copy::get('TesPengaturan.statuses.'.$status->value);
        }

        return Inertia::render('Tes/Pengaturan', [
            'title' => $title,
            'description' => Copy::get('TesPengaturan.description'),
            'breadcrumbs' => Copy::crumbs($title),
            'fields' => $this->form->fields(self::FIELDS, ['eligible_statuses' => $statuses]),
            'values' => $this->form->values(self::FIELDS),
            'action' => route('pengaturan.tes.update', absolute: false),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(
            ['eligible_statuses' => ['required', 'array', 'min:1']],
            [
                'eligible_statuses.required' => Copy::get('TesPengaturan.errors.statuses'),
                'eligible_statuses.min' => Copy::get('TesPengaturan.errors.statuses'),
                'eligible_statuses.array' => Copy::get('TesPengaturan.errors.statuses'),
            ],
        );

        $this->form->save(self::FIELDS, $request->only(array_keys(self::FIELDS)));

        Inertia::flash('success', Copy::get('Pengaturan.saved'));

        return to_route('pengaturan.tes');
    }
}
