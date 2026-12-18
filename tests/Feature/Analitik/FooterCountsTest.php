<?php

declare(strict_types=1);

use App\Modules\Analitik\Jobs\FlushVisits;
use App\Modules\Analitik\Models\AnalyticsDay;
use App\Modules\Analitik\Support\AnalitikVisitorCounts;
use App\Modules\Situs\Contracts\VisitorCounts;
use App\Platform\Modules\ModuleManager;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Analitik\AnalitikFixtures as Fx;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-01-10 03:00:00', 'UTC'));
});

function analitikSeedDays(): void
{
    foreach (['2026-12-31' => 100, '2027-01-02' => 20, '2027-01-09' => 5, '2027-01-10' => 3] as $date => $visitors) {
        AnalyticsDay::query()->create(['date' => $date, 'page_views' => $visitors * 2, 'visitors' => $visitors]);
    }
}

it('binds the Analitik counts over the Situs fallback', function (): void {
    expect(resolve(VisitorCounts::class))->toBeInstanceOf(AnalitikVisitorCounts::class);
});

it('counts visitors today, this month and in total', function (): void {
    school('a');
    analitikSeedDays();

    expect(resolve(VisitorCounts::class)->footer())->toBe(['today' => 3, 'month' => 28, 'total' => 128]);
});

it('shows the numbers in the footer of the public pages', function (): void {
    school('a');
    analitikSeedDays();

    $this->get('http://a.test/')->assertOk()->assertInertia(fn (Assert $page): Assert => $page
        ->where('site.visitors.today', '3')
        ->where('site.visitors.month', '28')
        ->where('site.visitors.total', '128'));
});

it('shows no counter while the setting or the module is off, or before the first visitor', function (): void {
    school('a');

    expect(resolve(VisitorCounts::class)->footer())->toBeNull();

    analitikSeedDays();
    AnalitikVisitorCounts::forget();
    expect(resolve(VisitorCounts::class)->footer())->not->toBeNull();

    schoolSetting('a', 'analytics.footer_counter', false);
    expect(resolve(VisitorCounts::class)->footer())->toBeNull();

    schoolSetting('a', 'analytics.footer_counter', true);
    resolve(ModuleManager::class)->disable('analitik');
    expect(resolve(VisitorCounts::class)->footer())->toBeNull();
});

it('caches the numbers and refreshes them after a flush', function (): void {
    school('a');
    analitikSeedDays();

    expect(resolve(VisitorCounts::class)->footer()['today'] ?? null)->toBe(3);

    AnalyticsDay::query()->whereKey('2027-01-10')->update(['visitors' => 9]);
    expect(resolve(VisitorCounts::class)->footer()['today'] ?? null)->toBe(3);

    Fx::visit('http://a.test/')->assertOk();
    dispatch_sync(new FlushVisits);

    expect(resolve(VisitorCounts::class)->footer()['today'] ?? null)->toBe(10);
});
