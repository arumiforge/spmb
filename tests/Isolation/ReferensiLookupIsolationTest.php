<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Referensi\Models\OriginSchoolLocal;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * Public Referensi lookups (GET /sekolah-asal/cari, /wilayah/daftar, /wilayah/cari): a school's own origin schools,
 * its region setting and its throttle counters never reach another school's answers (Octane: alternating hosts).
 */
it('never shows one school\'s own origin schools to another school', function (): void {
    school('a')->execute(static function (): void {
        OriginSchoolLocal::query()->create(['name' => 'SD Contoh Milik A', 'npsn' => '98000011', 'level' => 'sd']);
    });
    school('b')->execute(static function (): void {
        OriginSchoolLocal::query()->create(['name' => 'SD Contoh Milik B', 'npsn' => '98000012', 'level' => 'sd']);
    });
    School::forgetCurrent();

    foreach (['a', 'b', 'a', 'b'] as $key) {
        $other = $key === 'a' ? 'B' : 'A';
        $names = array_column($this->getJson('http://'.$key.'.test/sekolah-asal/cari?q=contoh+milik')->assertOk()->json('data'), 'name');

        expect($names[0])->toBe('SD Contoh Milik '.strtoupper($key))
            ->and($this->getJson('http://'.$key.'.test/sekolah-asal/cari?q=9800001'.($key === 'a' ? '2' : '1'))->json('data'))->toBe([])
            ->and($names)->not->toContain('SD Contoh Milik '.$other)
            ->and(School::current())->toBeNull();
    }
});

it('ranks by each school\'s own region and keeps throttle counters per school', function (): void {
    school('a')->execute(static fn () => resolve(SchoolSettings::class)->set('school.identity.region_code', '34.71'));
    school('b')->execute(static fn () => resolve(SchoolSettings::class)->set('school.identity.region_code', '33.74'));
    School::forgetCurrent();

    foreach (['a' => '34.71', 'b' => '33.74', 'a ' => '34.71'] as $key => $first) {
        $host = trim($key).'.test';

        expect($this->getJson('http://'.$host.'/wilayah/cari?q=kota&tingkat=2')->assertOk()->json('data.0.code'))->toBe($first);
    }

    foreach (range(1, 30) as $ignored) {
        $this->getJson('http://a.test/sekolah-asal/cari?q=berta')->assertOk();
    }

    $this->getJson('http://a.test/sekolah-asal/cari?q=berta')->assertTooManyRequests();
    $this->getJson('http://b.test/sekolah-asal/cari?q=berta')->assertOk();
    $this->getJson('http://b.test/wilayah/daftar?induk=33')->assertOk()->assertJsonCount(2, 'data');
});
