<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Http\Support\BrandImages;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Identitas sekolah" (`/pengaturan/sekolah`, permission `pengaturan.sekolah`, D-224): the school's name, contact,
 * social media, motto, parent organisation and the email sender. Values live in the settings store; the parent
 * organisation's logo is uploaded on its own (BrandImageController).
 */
final readonly class SekolahController
{
    /** Form field => catalogue key. */
    public const array FIELDS = [
        'name' => 'school.identity.name',
        'short_name' => 'school.identity.short_name',
        'npsn' => 'school.identity.npsn',
        'region_code' => 'school.identity.region_code',
        'address' => 'school.identity.address',
        'phone' => 'school.identity.phone',
        'whatsapp' => 'school.identity.whatsapp',
        'email' => 'school.identity.email',
        'map_embed' => 'school.identity.map_embed',
        'social' => 'school.identity.social_links',
        'motto' => 'school.identity.motto',
        'parent_organization_name' => 'school.identity.parent_organization_name',
        'mail_sender_name' => 'mail.sender_name',
        'mail_reply_to' => 'mail.reply_to',
    ];

    /** Networks of `school.identity.social_links` (an object network => address), as the public footer shows them. */
    public const array SOCIAL_NETWORKS = ['instagram', 'facebook', 'youtube', 'tiktok'];

    public function __construct(
        private SettingsForm $form,
        private BrandImages $images,
        private SchoolSettings $settings,
    ) {}

    public function show(): Response
    {
        $title = Copy::get('PengaturanSekolah.identity.title');
        $values = $this->form->values(self::FIELDS);
        $social = is_array($values['social']) ? $values['social'] : [];
        $values['social'] = array_combine(
            self::SOCIAL_NETWORKS,
            array_map(static fn (string $network): string => is_string($social[$network] ?? null) ? $social[$network] : '', self::SOCIAL_NETWORKS),
        );

        return Inertia::render('Pengaturan/Sekolah', [
            'title' => $title,
            'description' => Copy::get('PengaturanSekolah.identity.description'),
            'breadcrumbs' => Copy::crumbs($title),
            'fields' => $this->form->fields(self::FIELDS),
            'values' => $values,
            'socialNetworks' => self::SOCIAL_NETWORKS,
            'languages' => $this->languages(),
            'parentLogo' => [
                ...$this->images->slots(['logo-lembaga'])[0],
                'uploadUrl' => route('pengaturan.gambar.store', ['slot' => 'logo-lembaga'], false),
                'removeUrl' => route('pengaturan.gambar.destroy', ['slot' => 'logo-lembaga'], false),
            ],
            'action' => route('pengaturan.sekolah.update', absolute: false),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'social' => ['nullable', 'array:'.implode(',', self::SOCIAL_NETWORKS)],
            'social.*' => ['nullable', 'string', 'max:2048', 'url:http,https'],
        ], [
            'social.array' => Copy::get('PengaturanSekolah.identity.socialUnknown'),
            'social.*.url' => Copy::get('PengaturanSekolah.identity.socialInvalid'),
            'social.*.max' => Copy::get('PengaturanSekolah.identity.socialInvalid'),
        ]);

        $this->form->save(self::FIELDS, $request->only(array_keys(self::FIELDS)));

        Inertia::flash('success', Copy::get('Pengaturan.saved'));

        return to_route('pengaturan.sekolah');
    }

    /**
     * The school's public languages: the motto gets one translation field per extra language.
     *
     * @return list<string>
     */
    private function languages(): array
    {
        $languages = $this->settings->get('school.languages');

        return is_array($languages) ? array_values(array_filter($languages, is_string(...))) : ['id'];
    }
}
