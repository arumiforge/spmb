<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use App\Http\Frontend\Locales;
use App\Http\Frontend\SchoolBranding;
use App\Http\Frontend\Translations as Texts;
use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Situs\Data\BerandaData;
use App\Modules\Situs\Data\BerandaHeroData;
use App\Modules\Situs\Data\BerandaPhotoData;
use App\Modules\Situs\Data\BerandaSectionData;
use App\Modules\Situs\Providers\SitusServiceProvider;
use App\Modules\Situs\Support\WaveSchedule;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Support\Casts\Translations;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Home page of a school (`beranda`, `/`, `/en`, `/ar`; routes/web.php), served whether Situs is on or off (D-235).
 * The hero (name, tagline, motto, first photo or the logo) always shows; with Situs on, the sections of
 * `site.home_sections` follow (BerandaSectionData): this year's waves, coming dates, the steps of the school's flow,
 * more photos and the school's own texts. "Daftar" only once R11's form route exists.
 */
final readonly class BerandaController
{
    /** Box of a photo (3:2); uploads have no stored size, so the page reserves this ratio. */
    private const int PHOTO_WIDTH = 1200;

    private const int PHOTO_HEIGHT = 800;

    public function __construct(
        private SchoolSettings $settings,
        private ModuleManager $modules,
        private WaveSchedule $schedule,
    ) {}

    public function __invoke(Request $request): Response
    {
        // The wave cards and their labels come from the schedule page's group.
        Texts::share($request, 'SitusJadwal');

        $locale = Locales::current();
        $branding = SchoolBranding::current();
        $photos = $this->photos();
        $situs = $this->modules->isEnabled(SitusServiceProvider::KEY);
        $year = $situs ? $this->schedule->year() : null;
        $waves = $situs ? $this->schedule->waves($year, locale: $locale) : [];

        return Inertia::render('Situs/Beranda', new BerandaData(
            hero: new BerandaHeroData(
                name: $branding->name(),
                tagline: $this->translated('school.identity.tagline', $locale),
                motto: $this->translated('school.identity.motto', $locale),
                photo: $photos[0] ?? null,
                logo: $branding->logo(),
            ),
            sections: $situs ? BerandaSectionData::fromSetting($this->settings->get('site.home_sections'), $locale) : [],
            academicYear: $year?->code,
            waves: $waves,
            keyDates: $this->schedule->keyDates($waves),
            steps: $situs ? $this->steps() : [],
            photos: $situs ? array_slice($photos, 1) : [],
            links: $this->schedule->links($locale),
        ));
    }

    /**
     * Usable photos of `school.branding.hero_photos` (uploads or http(s) URLs), in their order.
     *
     * @return list<BerandaPhotoData>
     */
    private function photos(): array
    {
        $stored = $this->settings->get('school.branding.hero_photos');
        $photos = [];

        foreach (is_array($stored) ? $stored : [] as $value) {
            $url = is_string($value) ? SchoolBranding::assetUrl($value) : null;

            if ($url !== null) {
                $photos[] = new BerandaPhotoData(src: $url, width: self::PHOTO_WIDTH, height: self::PHOTO_HEIGHT);
            }
        }

        return $photos;
    }

    /**
     * Stage keys of the school's flow that are on, in order ("Cara mendaftar").
     *
     * @return list<string>
     */
    private function steps(): array
    {
        $steps = [];

        foreach (StandardFlow::current()['stages'] as $stage) {
            if ($stage['enabled']) {
                $steps[] = $stage['key'];
            }
        }

        return $steps;
    }

    /** A translated school setting in `$locale`, Indonesian when not translated; null when empty. */
    private function translated(string $key, string $locale): ?string
    {
        $value = $this->settings->get($key);

        if (! is_array($value) || ! is_string($value['id'] ?? null)) {
            return null;
        }

        /** @var array{id: string, en?: string|null, ar?: string|null} $value */
        $text = Translations::in($value, $locale);

        return $text !== null && trim($text) !== '' ? trim($text) : null;
    }
}
