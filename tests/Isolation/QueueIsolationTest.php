<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Tenancy\Models\IsolationProbe;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Jobs\RecordIsolationProbe;

beforeEach(function (): void {
    RecordIsolationProbe::$ranFor = [];
});

it('runs a job for the school that dispatched it, whatever school is current (Valkey queue)', function (): void {
    school('a');
    dispatch(new RecordIsolationProbe('queued-in-a'))->onConnection('redis')->onQueue('isolation');

    school('b');
    expect(Queue::connection('redis')->size('isolation'))->toBe(1);

    Artisan::call('queue:work', ['connection' => 'redis', '--queue' => 'isolation', '--once' => true, '--stop-when-empty' => true]);

    expect(RecordIsolationProbe::$ranFor)->toBe(['a'])
        ->and(School::current()?->slug)->toBe('b')
        ->and(IsolationProbe::query()->count())->toBe(0);

    school('a');
    expect(IsolationProbe::query()->pluck('label')->all())->toBe(['queued-in-a']);
});

it('runs a sync job for the current school and keeps it current', function (): void {
    school('b');
    dispatch_sync(new RecordIsolationProbe('sync-in-b'));

    expect(RecordIsolationProbe::$ranFor)->toBe(['b'])
        ->and(School::current()?->slug)->toBe('b')
        ->and(IsolationProbe::query()->pluck('label')->all())->toBe(['sync-in-b']);
});
