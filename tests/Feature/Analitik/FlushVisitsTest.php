<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Analitik\Enums\BreakdownDimension;
use App\Modules\Analitik\Jobs\FlushVisits;
use App\Modules\Analitik\Models\AnalyticsBreakdown;
use App\Modules\Analitik\Models\AnalyticsDay;
use App\Modules\Analitik\Providers\AnalitikServiceProvider;
use App\Modules\Analitik\Support\VisitBuffer;
use App\Platform\Modules\ModuleManager;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Tests\Feature\Analitik\AnalitikFixtures as Fx;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-01-10 03:00:00', 'UTC'));
});

/**
 * @return array<string, int>
 */
function analitikBreakdowns(): array
{
    $rows = [];

    foreach (AnalyticsBreakdown::query()->orderBy('dimension')->orderBy('value')->get() as $row) {
        $rows[$row->dimension->value.'|'.$row->value] = $row->views;
    }

    return $rows;
}

it('writes the buffered counts to the daily tables and empties the buffer', function (): void {
    $school = school('a');
    Fx::visit('http://a.test/')->assertOk();
    Fx::visit('http://a.test/jadwal', ['Referer' => 'https://facebook.com/post'], '198.51.100.9', Fx::PHONE)->assertOk();

    dispatch_sync(new FlushVisits);

    $day = AnalyticsDay::query()->sole();

    expect($day->date->toDateString())->toBe(Fx::DAY)
        ->and($day->page_views)->toBe(2)
        ->and($day->visitors)->toBe(2)
        ->and($day->updated_at)->not->toBeNull()
        ->and(analitikBreakdowns())->toBe([
            'device|desktop' => 1,
            'device|mobile' => 1,
            'language|id' => 2,
            'page|beranda' => 1,
            'page|situs.jadwal' => 1,
            'referrer|facebook.com' => 1,
            'referrer|langsung' => 1,
        ])
        ->and(Fx::buffer($school))->toBe([])
        ->and(resolve(VisitBuffer::class)->days($school->id))->toBe([]);
});

it('adds to the stored counts and counts nothing twice when run again', function (): void {
    $school = school('a');
    Fx::visit('http://a.test/')->assertOk();
    dispatch_sync(new FlushVisits);
    dispatch_sync(new FlushVisits);

    Fx::visit('http://a.test/')->assertOk();
    Fx::visit('http://a.test/', [], '198.51.100.30')->assertOk();
    dispatch_sync(new FlushVisits);
    dispatch_sync(new FlushVisits);

    $day = AnalyticsDay::query()->sole();

    expect($day->page_views)->toBe(3)
        ->and($day->visitors)->toBe(2)
        ->and(analitikBreakdowns()['page|beranda'])->toBe(3)
        ->and(AnalyticsBreakdown::query()->where('dimension', BreakdownDimension::Page)->count())->toBe(1)
        ->and(array_filter(Fx::keys($school), static fn (string $key): bool => str_contains($key, 'pending')))->toBe([]);
});

it('keeps counts pending when the write fails and writes them on the next run', function (): void {
    $school = school('a');
    Fx::visit('http://a.test/')->assertOk();

    DB::connection('tenant')->statement('ALTER TABLE analytics_daily RENAME TO analytics_daily_away');

    expect(fn () => dispatch_sync(new FlushVisits))->toThrow(QueryException::class);

    DB::connection('tenant')->statement('ALTER TABLE analytics_daily_away RENAME TO analytics_daily');
    Fx::visit('http://a.test/jadwal')->assertOk();

    expect(resolve(VisitBuffer::class)->days($school->id))->toBe([Fx::DAY]);

    dispatch_sync(new FlushVisits);

    expect(AnalyticsDay::query()->sole()->page_views)->toBe(2)
        ->and(analitikBreakdowns()['page|beranda'])->toBe(1)
        ->and(resolve(VisitBuffer::class)->days($school->id))->toBe([]);
});

it('writes each day of the buffer to its own row', function (): void {
    school('a');
    Fx::visit('http://a.test/')->assertOk();
    $this->travelTo(CarbonImmutable::parse('2027-01-10 18:00:00', 'UTC')); // 01:00 on the 11th in Jakarta
    Fx::visit('http://a.test/')->assertOk();

    dispatch_sync(new FlushVisits);

    expect(AnalyticsDay::query()->orderBy('date')->pluck('page_views', 'date')->mapWithKeys(
        static fn (int $views, string $date): array => [substr($date, 0, 10) => $views],
    )->all())->toBe(['2027-01-10' => 1, '2027-01-11' => 1]);
});

it('stores no IP address, user agent or visitor hash in the school database', function (): void {
    school('a');
    Fx::visit('http://a.test/', ['Referer' => 'https://example.org/x'])->assertOk();
    dispatch_sync(new FlushVisits);

    $dump = json_encode([
        DB::connection('tenant')->table('analytics_daily')->get(),
        DB::connection('tenant')->table('analytics_daily_breakdowns')->get(),
        DB::connection('tenant')->table('audit_logs')->get(),
    ]);

    expect((string) $dump)->not->toContain(Fx::IP)
        ->not->toContain('Chrome')
        ->not->toContain('Windows')
        ->and((string) $dump)->not->toMatch('/[0-9a-f]{32}/');
});

it('schedules the flush every five minutes for each school where Analitik is on', function (): void {
    school('a');
    school('b');
    resolve(ModuleManager::class)->disable('analitik');
    School::forgetCurrent();
    Queue::fake();

    $event = collect(resolve(Schedule::class)->events())
        ->first(static fn ($event): bool => $event->description === 'analitik:flush');

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('*/'.AnalitikServiceProvider::FLUSH_MINUTES.' * * * *');

    $event->run(app());

    Queue::assertPushedOn(FlushVisits::QUEUE, FlushVisits::class);
    Queue::assertPushed(FlushVisits::class, 1);
});

it('reads counters of a day only from the school buffer keys', function (): void {
    $school = school('a');
    Fx::visit('http://a.test/')->assertOk();

    $keys = Fx::keys($school);

    expect($keys)->not->toBeEmpty();

    foreach ($keys as $key) {
        expect($key)->toContain($school->id.':analitik:');
    }

    expect(Redis::connection()->exists(VisitBuffer::prefix($school->id).'days'))->toBe(1);
});
