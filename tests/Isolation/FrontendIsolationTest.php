<?php

declare(strict_types=1);

use App\Central\Models\School;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Public pages (`/`, `/en`, `/ar`) and the frontend demo show the school of the host and nothing of the previous
 * request's school: shared props, language and translations are built per request (Octane).
 */
it('shows each school its own name, language and shared props', function (): void {
    $this->withoutVite();
    schoolSetting('a', 'school.languages', ['id', 'ar']);
    schoolSetting('b', 'school.languages', ['id', 'en']);

    $visits = [
        ['a', '/', 'id', 'Sekolah A'],
        ['b', '/en', 'en', 'Sekolah B'],
        ['a', '/ar', 'ar', 'Sekolah A'],
        ['b', '/demo/dasbor', 'id', 'Sekolah B'],
        ['a', '/demo/dasbor', 'id', 'Sekolah A'],
        ['b', '/', 'id', 'Sekolah B'],
    ];

    foreach ($visits as [$key, $path, $locale, $name]) {
        $this->get('http://'.$key.'.test'.$path)
            ->assertOk()
            ->assertDontSee($key === 'a' ? 'Sekolah B' : 'Sekolah A')
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('school.name', $name)
                ->where('locale', $locale)
                ->etc());

        expect(School::current())->toBeNull();
    }
});

it('does not carry one page\'s translation groups into the next request', function (): void {
    $this->withoutVite();
    school('a', makeCurrent: false);

    $this->get('http://a.test/demo/dasbor')->assertOk();

    expect($this->get('http://a.test/')->inertiaProps('t'))->not->toHaveKey('Dasbor');
});
