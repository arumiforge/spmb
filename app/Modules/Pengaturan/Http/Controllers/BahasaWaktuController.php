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
 * "Bahasa dan waktu" (`/pengaturan/bahasa-waktu`, permission `pengaturan.sekolah`, D-224): the languages of the
 * public pages (`school.languages`, limited by `plan.languages`; Indonesian is always on) and the school's time
 * zone (`school.timezone`).
 */
final readonly class BahasaWaktuController
{
    public const array FIELDS = [
        'languages' => 'school.languages',
        'timezone' => 'school.timezone',
    ];

    /** The language every school keeps: the public pages and every message start from Indonesian. */
    public const string BASE_LANGUAGE = 'id';

    public function __construct(private SettingsForm $form, private PlanLimits $limits) {}

    public function show(): Response
    {
        $title = Copy::get('PengaturanSekolah.locale.title');
        $values = $this->form->values(self::FIELDS);
        $selected = is_array($values['languages']) ? $values['languages'] : [];

        return Inertia::render('Pengaturan/BahasaWaktu', [
            'title' => $title,
            'description' => Copy::get('PengaturanSekolah.locale.description'),
            'breadcrumbs' => Copy::crumbs($title),
            'fields' => $this->form->fields(self::FIELDS, [
                'timezone' => array_combine(
                    SettingsCatalogue::TIMEZONES,
                    array_map(static fn (string $zone): string => Copy::get('PengaturanSekolah.locale.zones.'.$zone), SettingsCatalogue::TIMEZONES),
                ),
            ]),
            'values' => [
                ...$values,
                'languages' => array_values(array_unique([self::BASE_LANGUAGE, ...$selected])),
            ],
            'languages' => array_map(fn (string $code): array => [
                'value' => $code,
                'label' => Copy::get('PengaturanSekolah.locale.names.'.$code),
                'locked' => $code === self::BASE_LANGUAGE,
                'allowed' => $code === self::BASE_LANGUAGE || $this->limits->allows(PlanLimitKey::Languages, $code),
            ], SettingsCatalogue::LANGUAGES),
            'action' => route('pengaturan.bahasa-waktu.update', absolute: false),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(['languages' => ['array'], 'languages.*' => ['string']]);

        /** @var list<string> $languages */
        $languages = array_values(array_unique([self::BASE_LANGUAGE, ...$request->array('languages')]));

        foreach ($languages as $code) {
            if ($code !== self::BASE_LANGUAGE && in_array($code, SettingsCatalogue::LANGUAGES, true)
                && ! $this->limits->allows(PlanLimitKey::Languages, $code)) {
                throw ValidationException::withMessages(['languages' => PlanLimitKey::Languages->refusal()]);
            }
        }

        $this->form->save(self::FIELDS, [
            'languages' => $languages,
            'timezone' => $request->input('timezone'),
        ]);

        Inertia::flash('success', Copy::get('Pengaturan.saved'));

        return to_route('pengaturan.bahasa-waktu');
    }
}
