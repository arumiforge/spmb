<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Central\Models\School;
use App\Console\Commands\Testing\BrowserFixture;
use App\Http\Frontend\Locales;
use App\Modules\Situs\Models\SiteNewsItem;
use App\Modules\Situs\Models\SiteQnaItem;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * TESTING ONLY (in a school): the public site of the school as a spec needs it, and what the spec asserts against.
 * Data (all optional):
 * - `settings`: `{key: value}` of catalogue settings (`site.*`, `school.identity.*`, …); null forgets the stored value;
 * - `news`: the ticker messages (`site_news_items` rows, e.g. `{text, text_en, url}`), replacing every existing one;
 * - `qna`: the questions and answers (`site_qna_items` rows), replacing every existing one.
 * Returns the school's name, slug, enabled languages and the identity settings the footer shows.
 */
final class SitusSite implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        $settings = resolve(SchoolSettings::class);

        foreach (is_array($data['settings'] ?? null) ? $data['settings'] : [] as $key => $value) {
            $value === null ? $settings->forget((string) $key) : $settings->set((string) $key, $value);
        }

        if (is_array($data['news'] ?? null)) {
            SiteNewsItem::query()->get()->each->delete();

            foreach (array_values($data['news']) as $index => $row) {
                SiteNewsItem::query()->create([...['sort_order' => $index, 'is_active' => true], ...(array) $row]);
            }
        }

        if (is_array($data['qna'] ?? null)) {
            SiteQnaItem::query()->get()->each->delete();

            foreach (array_values($data['qna']) as $index => $row) {
                SiteQnaItem::query()->create([...['sort_order' => $index, 'is_published' => true], ...(array) $row]);
            }
        }

        $text = static fn (string $key): string => is_string($value = $settings->get($key)) ? $value : '';

        return [
            'slug' => School::current()?->slug,
            'name' => School::current()?->name,
            'languages' => Locales::enabled(),
            'identity' => [
                'address' => $text('school.identity.address'),
                'phone' => $text('school.identity.phone'),
                'whatsapp' => $text('school.identity.whatsapp'),
                'email' => $text('school.identity.email'),
            ],
        ];
    }
}
