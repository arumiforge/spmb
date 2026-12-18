<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;

it('shares the seo prop on every request, not only the first one (Octane)', function (): void {
    school('a');

    foreach (range(1, 2) as $request) {
        $this->get('http://a.test/persyaratan')
            ->assertOk()
            ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
                ->where('seo.title', static fn (string $title): bool => $title !== ''));
    }
});

it('leaves the site and seo props empty on pages that are not public', function (): void {
    school('a');

    $this->get('http://a.test/masuk')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('site', null)
            ->where('seo', null));
});

it('prints robots and hreflang once, from the seo prop, when the page is not rendered on the server', function (): void {
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);

    $html = $this->get('http://a.test/persyaratan')->assertOk()->getContent();

    expect(substr_count((string) $html, 'name="robots"'))->toBe(1)
        ->and($html)->toContain('content="noindex, nofollow"')
        ->and($html)->toContain('hreflang="ar"')
        ->and($html)->toContain('hreflang="x-default"');
});
