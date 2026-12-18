<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Platform\Settings\Contracts\PlatformSettings;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\DatabaseSchoolSettings;
use App\Platform\Settings\DatabaseSettings;
use App\Tenancy\Exceptions\NoCurrentSchool;
use Illuminate\Support\Facades\Cache;

/**
 * School settings in one application (like one Octane worker) serving A, then B, then A: each school sees only its
 * own values and cache, and nothing is kept in memory once no school is current.
 */
it('keeps school settings apart in one process', function (): void {
    $settings = resolve(SchoolSettings::class);

    school('a');
    $settings->set('school.identity.short_name', 'Sekolah A');
    $settings->set('messages.fonnte_token', 'token-a-1111');

    school('b');
    expect($settings->get('school.identity.short_name'))->toBeNull()
        ->and($settings->get('messages.fonnte_token'))->toBeNull();
    $settings->set('school.identity.short_name', 'Sekolah B');

    foreach (['a' => 'Sekolah A', 'b' => 'Sekolah B', 'a ' => 'Sekolah A'] as $key => $name) {
        school(trim($key));

        // The held instance and a fresh one (next request) agree.
        app()->forgetScopedInstances();
        expect($settings->get('school.identity.short_name'))->toBe($name)
            ->and(resolve(SchoolSettings::class)->get('school.identity.short_name'))->toBe($name);
    }

    school('b');
    expect($settings->get('messages.fonnte_token'))->toBeNull();
});

it('keeps the settings cache per school', function (): void {
    $a = school('a');
    resolve(SchoolSettings::class)->set('school.identity.short_name', 'Sekolah A');
    resolve(SchoolSettings::class)->get('school.identity.short_name');
    $cachedA = Cache::get(DatabaseSchoolSettings::CACHE_KEY);

    // Making a school current reads its settings (time zone), so B's own empty rows are cached, never A's.
    school('b');
    expect(Cache::get(DatabaseSchoolSettings::CACHE_KEY))->toBe([]);
    resolve(SchoolSettings::class)->get('school.identity.short_name');
    expect(Cache::get(DatabaseSchoolSettings::CACHE_KEY))->toBe([]);

    $a->makeCurrent();
    expect(Cache::get(DatabaseSchoolSettings::CACHE_KEY))->toBe($cachedA);

    School::forgetCurrent();
    expect(Cache::get(DatabaseSchoolSettings::CACHE_KEY))->toBeNull();
});

it('drops values from memory when the school is forgotten', function (): void {
    $settings = resolve(SchoolSettings::class);
    assert($settings instanceof DatabaseSettings);

    school('a');
    $settings->set('school.identity.short_name', 'Sekolah A');
    $settings->get('school.identity.short_name');
    expect($settings->isLoaded())->toBeTrue();

    School::forgetCurrent();
    expect($settings->isLoaded())->toBeFalse()
        ->and(fn (): mixed => $settings->get('school.identity.short_name'))->toThrow(NoCurrentSchool::class);

    school('b');
    expect($settings->isLoaded())->toBeFalse()
        ->and($settings->get('school.identity.short_name'))->toBeNull();
});

it('gives every request a fresh store', function (): void {
    school('a');
    $first = resolve(SchoolSettings::class);
    $platform = resolve(PlatformSettings::class);

    app()->forgetScopedInstances();

    expect(resolve(SchoolSettings::class))->not->toBe($first)
        ->and(resolve(PlatformSettings::class))->not->toBe($platform);
});
