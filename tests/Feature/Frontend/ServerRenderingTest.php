<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    $this->withoutVite();
    config([
        'inertia.ssr.enabled' => true,
        'inertia.ssr.ensure_bundle_exists' => false,
    ]);
});

it('renders public pages on the server', function (): void {
    schoolSetting('a', 'school.languages', ['id', 'en']);
    Http::fake(['*' => Http::response(['head' => ['<meta name="ssr" content="on">'], 'body' => '<div id="app">SSR</div>'])]);

    $this->get('http://a.test/en')
        ->assertOk()
        ->assertSee('<div id="app">SSR</div>', false)
        ->assertSee('<meta name="ssr" content="on">', false);

    Http::assertSentCount(1);
});

it('falls back to rendering in the browser when the SSR server is down', function (): void {
    school('a', makeCurrent: false);
    config(['inertia.ssr.url' => 'http://127.0.0.1:1']);

    $this->get('http://a.test/')
        ->assertOk()
        ->assertSee('data-page="app"', false);
});

it('does not render on the server when SSR is switched off', function (): void {
    school('a', makeCurrent: false);
    config(['inertia.ssr.enabled' => false]);
    Http::fake();

    $this->get('http://a.test/')->assertOk()->assertSee('data-page="app"', false);

    Http::assertNothingSent();
});
