<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Analitik\Jobs\FlushVisits;
use App\Modules\Analitik\Models\AnalyticsDay;
use App\Modules\Analitik\Support\AnalitikVisitorCounts;
use App\Modules\Analitik\Support\VisitBuffer;
use App\Modules\Situs\Contracts\VisitorCounts;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Tests\Feature\Analitik\AnalitikFixtures as Fx;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-01-10 03:00:00', 'UTC'));
});

it('counts a visit only for the school whose site was visited', function (): void {
    $a = school('a');
    $b = school('b', makeCurrent: false);
    School::forgetCurrent();

    Fx::visit('http://a.test/')->assertOk();
    Fx::visit('http://a.test/jadwal')->assertOk();

    expect(Fx::buffer($a)['views'] ?? null)->toBe('2')
        ->and(Fx::buffer($b))->toBe([])
        ->and(Fx::keys($b))->toBe([]);

    // The same browser on the other school's site is a visitor there too: the visitor sets are per school.
    Fx::visit('http://b.test/')->assertOk();

    expect(Fx::buffer($b)['visitors'] ?? null)->toBe('1')
        ->and(Fx::buffer($a)['visitors'] ?? null)->toBe('1');
});

it('keeps every Valkey key and the daily salt per school', function (): void {
    $a = school('a');
    $b = school('b', makeCurrent: false);
    School::forgetCurrent();

    Fx::visit('http://a.test/')->assertOk();
    Fx::visit('http://b.test/')->assertOk();

    foreach ([$a, $b] as $school) {
        foreach (Fx::keys($school) as $key) {
            expect($key)->toContain(VisitBuffer::prefix($school->id));
        }
    }

    $salt = static fn (School $school): mixed => Redis::connection()
        ->get(VisitBuffer::prefix($school->id).'salt:'.Fx::DAY);

    expect($salt($a))->toBeString()
        ->and($salt($b))->toBeString()
        ->and($salt($a))->not->toBe($salt($b));
});

it('flushes the current school only', function (): void {
    $a = school('a');
    $b = school('b', makeCurrent: false);
    School::forgetCurrent();
    Fx::visit('http://a.test/')->assertOk();
    Fx::visit('http://b.test/')->assertOk();

    $a->makeCurrent();
    dispatch_sync(new FlushVisits);

    expect(AnalyticsDay::query()->sole()->page_views)->toBe(1)
        ->and(Fx::buffer($a))->toBe([])
        ->and(Fx::buffer($b)['views'] ?? null)->toBe('1');

    $b->makeCurrent();
    expect(AnalyticsDay::query()->count())->toBe(0);
});

it('runs a queued flush for the school that dispatched it (Valkey queue)', function (): void {
    $a = school('a');
    $b = school('b', makeCurrent: false);
    School::forgetCurrent();
    Fx::visit('http://a.test/')->assertOk();
    Fx::visit('http://b.test/')->assertOk();

    $a->makeCurrent();
    dispatch(new FlushVisits)->onConnection('redis')->onQueue('isolation-analitik');

    $b->makeCurrent();
    expect(Queue::connection('redis')->size('isolation-analitik'))->toBe(1);

    Artisan::call('queue:work', ['connection' => 'redis', '--queue' => 'isolation-analitik', '--once' => true, '--stop-when-empty' => true]);

    expect(School::current()?->slug)->toBe('b')
        ->and(AnalyticsDay::query()->count())->toBe(0)
        ->and(Fx::buffer($b)['views'] ?? null)->toBe('1')
        ->and(Fx::buffer($a))->toBe([]);

    $a->makeCurrent();
    expect(AnalyticsDay::query()->sole()->page_views)->toBe(1);
});

it('shows each school its own footer counts', function (): void {
    school('a');
    AnalyticsDay::query()->create(['date' => Fx::DAY, 'page_views' => 10, 'visitors' => 7]);
    expect(resolve(VisitorCounts::class)->footer())->toBe(['today' => 7, 'month' => 7, 'total' => 7]);

    school('b');
    expect(resolve(VisitorCounts::class)->footer())->toBeNull();

    AnalyticsDay::query()->create(['date' => Fx::DAY, 'page_views' => 2, 'visitors' => 1]);
    AnalitikVisitorCounts::forget(); // the cached numbers of b only
    expect(resolve(VisitorCounts::class)->footer())->toBe(['today' => 1, 'month' => 1, 'total' => 1]);

    school('a');
    expect(resolve(VisitorCounts::class)->footer())->toBe(['today' => 7, 'month' => 7, 'total' => 7]);
});
