<?php

declare(strict_types=1);

namespace App\Modules\Kartu\Http\Controllers;

use App\Modules\Kartu\Cards\CardAvailability;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Kartu dan halaman status" (`/pengaturan/kartu`, permission `pengaturan.pendaftaran`, D-246, D-247): when the
 * applicant may download the card, the note printed on it, and whether the status page lets applicants fix their
 * data or upload documents. Saved through SettingsForm (catalogue rules, audited).
 */
final readonly class PengaturanController
{
    public const array FIELDS = [
        'available_when' => 'card.available_when',
        'note' => 'card.note',
        'corrections_enabled' => 'status_page.corrections_enabled',
        'uploads_enabled' => 'status_page.uploads_enabled',
    ];

    public function __construct(private SettingsForm $form) {}

    public function show(): Response
    {
        $title = Copy::get('Kartu.settings.title');

        return Inertia::render('Kartu/Pengaturan', [
            'title' => $title,
            'description' => Copy::get('Kartu.settings.description'),
            'breadcrumbs' => Copy::crumbs($title),
            'fields' => $this->form->fields(self::FIELDS, [
                'available_when' => [
                    CardAvailability::IMMEDIATELY => Copy::get('Kartu.settings.when.'.CardAvailability::IMMEDIATELY),
                    CardAvailability::AFTER_CHECK => Copy::get('Kartu.settings.when.'.CardAvailability::AFTER_CHECK),
                ],
            ]),
            'values' => $this->form->values(self::FIELDS),
            'action' => route('pengaturan.kartu.update', absolute: false),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->form->save(self::FIELDS, $request->only(array_keys(self::FIELDS)));

        Inertia::flash('success', Copy::get('Pengaturan.saved'));

        return to_route('pengaturan.kartu');
    }
}
