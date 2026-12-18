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
