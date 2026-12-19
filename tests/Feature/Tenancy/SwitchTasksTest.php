<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Tenancy\Exceptions\NoCurrentSchool;
use App\Tenancy\Tasks\PrefixCacheTask;
use App\Tenancy\Tasks\PrefixStorageTask;
use App\Tenancy\Tasks\SwitchSchoolDatabaseTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

it('points the tenant connection at the current school database', function (): void {
    $a = school('a');

    expect(SwitchSchoolDatabaseTask::currentDatabase())->toBe($a->database_name)
        ->and(DB::connection('tenant')->getDatabaseName())->toBe($a->database_name)
        ->and(DB::connection('tenant')->scalar('select current_database()'))->toBe($a->database_name);

    $b = school('b');

    expect(DB::connection('tenant')->scalar('select current_database()'))->toBe($b->database_name);
});

it('refuses the tenant connection without a current school', function (): void {
    school('a');
    School::forgetCurrent();

    expect(SwitchSchoolDatabaseTask::currentDatabase())->toBeNull();

    DB::connection('tenant')->scalar('select 1');
})->throws(NoCurrentSchool::class);

it('prefixes the cache with the school id and central without a school', function (): void {
    $central = Cache::getPrefix();
    expect($central)->toStartWith(PrefixCacheTask::CENTRAL_PREFIX);

    $a = school('a');
    expect(Cache::getPrefix())->toBe($a->id.':')
        ->and(Cache::store('redis')->getPrefix())->toBe($a->id.':');

    School::forgetCurrent();
    expect(Cache::getPrefix())->toBe($central);
});

it('stores the cache in Valkey under spmb:<env>:<school uuid>:', function (): void {
    $a = school('a');
    Cache::put('switch-test', 'value', 60);

    $redis = Cache::store('redis')->getStore()->connection();
    $connectionPrefix = (string) config('database.redis.options.prefix');

    // phpredis adds the connection prefix itself, so the full key is spmb:test:<worker>:<school uuid>:switch-test.
    expect($connectionPrefix)->toStartWith('spmb:test:')
        ->and($redis->client()->getOption(Redis::OPT_PREFIX))->toBe($connectionPrefix)
        ->and($redis->client()->exists($a->id.':switch-test'))->toBeTruthy();
});

it('roots the school disk at schools/<school uuid>', function (): void {
    $a = school('a');

    expect(Storage::disk('school')->path('x.txt'))
        ->toBe(storage_path('app/schools/'.$a->id.'/x.txt'));

    School::forgetCurrent();

    expect(Storage::disk('school')->path('x.txt'))
        ->toBe(storage_path('app/schools/_no_school/x.txt'))
        ->and(PrefixStorageTask::schoolRoot($a->id))->toBe(storage_path('app/schools/'.$a->id));
});

it('gives a started session store back when the request leaves the school it ran code for', function (): void {
    School::forgetCurrent();
    $store = resolve('session')->driver();
    $store->start();
    $store->flash('status', 'saved');

    school('a', makeCurrent: false)->execute(static function () use ($store): void {
        expect(resolve('session')->driver())->not->toBe($store);
    });

    expect(resolve('session')->driver())->toBe($store)
        ->and(resolve('session.store'))->toBe($store)
        ->and($store->get('status'))->toBe('saved');
});

it('builds a fresh store for the same prefix in a later request', function (): void {
    School::forgetCurrent();
    $store = resolve('session')->driver();
    $store->start();

    school('a', makeCurrent: false)->makeCurrent();
    app()->instance('request', Request::create('/'));
    School::forgetCurrent();

    expect(resolve('session')->driver())->not->toBe($store);
});
