<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

/**
 * The school's own introduction on "Persyaratan" and "Jadwal" (D-264): in the page language with Indonesian as
 * fallback, null (standard text) while the school wrote none.
 */
beforeEach(function (): void {
    $this->withoutVite();
    school('a', makeCurrent: false);
    school('b', makeCurrent: false);
});

it('gives each school its own introduction', function (string $setting, string $path, string $prop): void {
    schoolSetting('a', $setting, ['id' => 'Pengantar sekolah', 'en' => 'School introduction']);
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);

    foreach (['http://a.test' => 'Pengantar sekolah', 'http://a.test/en' => 'School introduction', 'http://a.test/ar' => 'Pengantar sekolah', 'http://b.test' => null] as $host => $text) {
        $this->get($host.$path)->assertOk()->assertInertia(fn (Assert $page): Assert => $page->where($prop, $text));
    }
})->with([
    'requirements' => ['site.requirements.intro', '/persyaratan', 'persyaratan.intro'],
    'schedule' => ['site.schedule.intro', '/jadwal', 'intro'],
]);
