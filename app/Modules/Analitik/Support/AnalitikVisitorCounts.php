<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Support;

use App\Central\Models\School;
use App\Modules\Analitik\Models\AnalyticsDay;
use App\Modules\Analitik\Providers\AnalitikServiceProvider;
use App\Modules\Situs\Contracts\VisitorCounts;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Tenancy\Tasks\SetLocaleAndTimezoneTask;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Footer counter of the public site (D-106, D-236): visitors today, this month and in total from `analytics_daily`
 * (counts still in the Valkey buffer show after the next FlushVisits run), cached per school (the cache prefix is
 * the school's) for a few minutes. Null while Analitik or `analytics.footer_counter` is off, and while no visitor
 * has been recorded yet (a new site shows no row of zeros).
 */
final readonly class AnalitikVisitorCounts implements VisitorCounts
{
    /** Cache key (inside the school's cache prefix). */
    public const string CACHE_KEY = 'analitik:footer';

    /** Seconds the numbers are cached. */
    public const int CACHE_SECONDS = 300;

    public function __construct(private ModuleManager $modules) {}

    public function footer(): ?array
    {
        if (! School::current() instanceof School
            || ! $this->modules->isEnabled(AnalitikServiceProvider::KEY)
            || resolve(SchoolSettings::class)->get('analytics.footer_counter') !== true) {
            return null;
        }

        $today = CarbonImmutable::now($this->timezone())->toDateString();

        /** @var array{date: string, today: int, month: int, total: int} $cached */
        $cached = Cache::get(self::CACHE_KEY);

        if (! is_array($cached) || ($cached['date'] ?? null) !== $today) {
            $cached = ['date' => $today, ...$this->query($today)];
            Cache::put(self::CACHE_KEY, $cached, self::CACHE_SECONDS);
        }

        if ($cached['total'] <= 0) {
            return null;
        }

        return ['today' => $cached['today'], 'month' => $cached['month'], 'total' => $cached['total']];
    }

    /**
     * Drops the cached numbers of the current school (after FlushVisits wrote new ones).
     */
    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array{today: int, month: int, total: int}
     */
    private function query(string $today): array
    {
        $monthStart = substr($today, 0, 8).'01';

        $row = AnalyticsDay::query()
            ->toBase()
            ->selectRaw('COALESCE(SUM(visitors) FILTER (WHERE date = ?), 0) AS today', [$today])
            ->selectRaw('COALESCE(SUM(visitors) FILTER (WHERE date >= ? AND date <= ?), 0) AS month', [$monthStart, $today])
            ->selectRaw('COALESCE(SUM(visitors), 0) AS total')
            ->first();

        $value = static fn (string $column): int => is_object($row) && is_numeric($row->{$column} ?? null) ? (int) $row->{$column} : 0;

        return ['today' => $value('today'), 'month' => $value('month'), 'total' => $value('total')];
    }

    private function timezone(): string
    {
        $zone = config(SetLocaleAndTimezoneTask::DISPLAY_TIMEZONE_KEY);

        return is_string($zone) && $zone !== '' ? $zone : SetLocaleAndTimezoneTask::DEFAULT_DISPLAY_TIMEZONE;
    }
}
