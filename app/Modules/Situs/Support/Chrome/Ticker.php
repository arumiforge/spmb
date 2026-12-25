<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support\Chrome;

use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Situs\Models\SiteNewsItem;
use Carbon\CarbonImmutable;

/**
 * The news ticker under the header (D-103, D-235): the active messages of `site_news_items` whose date window
 * contains today in the school's time zone, in the page language (Indonesian when not translated), each shown for
 * `site.ticker.interval_seconds` (D-264). Null while `site.ticker.enabled` is off or nothing is showing.
 */
final readonly class Ticker
{
    /** Seconds per message when the setting is empty (D-103). */
    private const int DEFAULT_SECONDS = 5;

    public function __construct(private SettingReader $settings, private SchoolTime $time) {}

    /**
     * @return array{interval: int, items: list<array{text: string, url: string|null, external: bool}>}|null
     */
    public function data(): ?array
    {
        if (! $this->settings->flag('site.ticker.enabled')) {
            return null;
        }

        $today = CarbonImmutable::now($this->time->zone())->toDateString();
        $items = [];

        foreach (SiteNewsItem::query()->showingOn($today)->get() as $item) {
            $text = trim($item->translated('text') ?? '');

            if ($text === '') {
                continue;
            }

            $url = trim((string) $item->url);
            $external = Identity::isWebAddress($url);
            $internal = preg_match('#^/(?!/)\S*$#', $url) === 1;

            $items[] = ['text' => $text, 'url' => $external || $internal ? $url : null, 'external' => $external];
        }

        return $items === [] ? null : [
            'interval' => $this->settings->number('site.ticker.interval_seconds', self::DEFAULT_SECONDS) * 1000,
            'items' => $items,
        ];
    }
}
