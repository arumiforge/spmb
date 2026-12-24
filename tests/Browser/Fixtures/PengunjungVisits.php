<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Console\Commands\Testing\BrowserFixture;
use App\Modules\Analitik\Models\AnalyticsBreakdown;
use App\Modules\Analitik\Models\AnalyticsDay;
use App\Modules\Analitik\Staff\Support\VisitorRange;

/**
 * TESTING ONLY: daily visitor totals of the last 70 days of the school (`--school`) with a few pages, origins,
 * devices and languages, so the Pengunjung page has something to draw. Writes the same rows every time, so it can run
 * again; anything the browser tests themselves were counted for on those days is replaced.
 */
final class PengunjungVisits implements BrowserFixture
{
    private const array GROUPS = [
        'page' => ['beranda' => 9, 'pendaftaran.formulir' => 6, 'cek-status' => 4, 'situs.jadwal' => 2, 'lainnya' => 1],
        'referrer' => ['langsung' => 7, 'www.google.com' => 5, 'l.instagram.com' => 2],
        'device' => ['mobile' => 14, 'desktop' => 7, 'tablet' => 1],
        'language' => ['id' => 19, 'en' => 2, 'ar' => 1],
    ];

    public function __invoke(array $data): array
    {
        $today = VisitorRange::today();

        for ($ago = 0; $ago < 70; $ago++) {
            $date = $today->subDays($ago)->toDateString();
            $visitors = 4 + ($ago * 7) % 23;

            AnalyticsDay::query()->updateOrCreate(['date' => $date], ['visitors' => $visitors, 'page_views' => $visitors * 3]);
            AnalyticsBreakdown::query()->where('date', $date)->delete();

            foreach (self::GROUPS as $dimension => $values) {
                foreach ($values as $value => $views) {
                    AnalyticsBreakdown::query()->create([
                        'date' => $date, 'dimension' => $dimension, 'value' => $value, 'views' => $views,
                    ]);
                }
            }
        }

        return ['today' => $today->toDateString()];
    }
}
