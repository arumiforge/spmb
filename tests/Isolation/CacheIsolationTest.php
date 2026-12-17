<?php

declare(strict_types=1);

use App\Central\Models\School;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

it('keeps the same cache key apart per school and for central', function (): void {
    Cache::put('shared-key', 'central', 60);

    school('a');
    expect(Cache::get('shared-key'))->toBeNull();
    Cache::put('shared-key', 'from-a', 60);

    school('b');
    expect(Cache::get('shared-key'))->toBeNull();
    Cache::put('shared-key', 'from-b', 60);

    school('a');
    expect(Cache::get('shared-key'))->toBe('from-a');

    School::forgetCurrent();
    expect(Cache::get('shared-key'))->toBe('central');
});

it('keeps locks and rate limiters apart per school', function (): void {
    school('a');
    $lock = Cache::lock('import', 30);
    expect($lock->get())->toBeTrue();
    RateLimiter::hit('login:someone', 60);

    school('b');
    expect(Cache::lock('import', 30)->get())->toBeTrue()
        ->and((int) RateLimiter::attempts('login:someone'))->toBe(0);

    school('a');
    expect((int) RateLimiter::attempts('login:someone'))->toBe(1);
    $lock->release();
});
