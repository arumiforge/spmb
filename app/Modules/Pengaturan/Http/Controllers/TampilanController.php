<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Http\Support\BrandImages;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Tampilan" (`/pengaturan/tampilan`, permission `pengaturan.sekolah`, D-224): brand colour, picture accent, logos,
 * icons, share image and cover photos. Colour and accent are saved with the form; every image is uploaded or
 * removed on its own (BrandImageController), so a big photo never holds up the rest.
 */
final readonly class TampilanController
{
    public const array FIELDS = [
        'brand_color' => 'school.branding.brand_color',
        'art_accent' => 'school.branding.art_accent',
    ];

    /**
     * Accents the pictures may use instead of the brand colour (`school.branding.art_accent`; empty = follow the
     * brand colour). The catalogue keeps the key a free string; this page offers only these.
     */
    public const array ART_ACCENTS = ['hijau'];

    /** Single-image slots shown on this page, in order. */
    private const array SLOTS = ['logo-persegi', 'logo-melebar', 'logo-gelap', 'ikon-aplikasi', 'ikon-tab', 'gambar-bagikan'];

    public function __construct(private SettingsForm $form, private BrandImages $images) {}

    public function show(): Response
    {
        $title = Copy::get('PengaturanSekolah.look.title');

        return Inertia::render('Pengaturan/Tampilan', [
            'title' => $title,
            'description' => Copy::get('PengaturanSekolah.look.description'),
            'breadcrumbs' => Copy::crumbs($title),
            'fields' => $this->form->fields(self::FIELDS),
            'values' => $this->form->values(self::FIELDS),
            'artAccents' => self::ART_ACCENTS,
            'images' => array_map(static fn (array $image): array => [
                ...$image,
                'uploadUrl' => route('pengaturan.gambar.store', ['slot' => $image['slot']], false),
                'removeUrl' => route('pengaturan.gambar.destroy', ['slot' => $image['slot']], false),
            ], $this->images->slots(self::SLOTS)),
            'hero' => [
                'photos' => array_map(fn (string $path): array => [
                    'file' => basename($path),
                    'url' => $this->images->url($path),
                    'removeUrl' => route('pengaturan.gambar.hero.destroy', ['file' => basename($path)], false),
                ], $this->images->heroPhotos()),
                'max' => $this->images->heroLimit(),
                'maxKb' => BrandImages::maxKb(BrandImages::HERO_SLOT),
                'uploadUrl' => route('pengaturan.gambar.store', ['slot' => BrandImages::HERO_SLOT], false),
            ],
            'accept' => BrandImages::MIME_TYPES,
            'action' => route('pengaturan.tampilan.update', absolute: false),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(
            ['art_accent' => ['nullable', 'string', Rule::in(self::ART_ACCENTS)]],
            ['art_accent.in' => Copy::get('PengaturanSekolah.look.accentUnknown')],
        );

        $this->form->save(self::FIELDS, $request->only(array_keys(self::FIELDS)));

        Inertia::flash('success', Copy::get('Pengaturan.saved'));

        return to_route('pengaturan.tampilan');
    }
}
